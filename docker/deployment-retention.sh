#!/usr/bin/env bash
# Remove only resources recorded by this stack's deployment helper.
retention_database_volumes() {
    local -a database_metadata=()
    [[ -f "$1/database-volumes.meta" ]] || return 0
    mapfile -t database_metadata < "$1/database-volumes.meta" || return 1
    [[ "${#database_metadata[@]}" = 3 && "${database_metadata[0]}" = "$PROJECT_NAME" ]] || return 1
    [[ "${database_metadata[1]}" =~ ^[a-zA-Z0-9][a-zA-Z0-9_.-]*$ && "${database_metadata[2]}" =~ ^[a-zA-Z0-9][a-zA-Z0-9_.-]*$ ]] || return 1
    printf '%s\n' "${database_metadata[1]}" "${database_metadata[2]}"
}

# Images are pulled by digest. That reference outlives the rollback tags and is
# not covered by "docker image prune", so release it while the tags still exist.
# Keep it when a container or a tag outside this rollback set needs the image.
release_deployment_image_digests() {
    local tag="$1" own_prefix="$2" image_id names name containers used_images
    image_id="$(docker image inspect "$tag" --format '{{.Id}}')" || return 1
    names="$(docker image inspect "$tag" --format '{{range .RepoTags}}{{println .}}{{end}}')" || return 1
    while IFS= read -r name; do
        [[ -z "$name" || "$name" = "$own_prefix"* || "$name" = *@sha256:* ]] || return 0
    done <<< "$names"
    # The "ancestor" filter misses containers created from a digest reference.
    containers="$(docker ps --all --quiet)" || return 1
    if [[ -n "$containers" ]]; then
        # shellcheck disable=SC2086
        used_images="$(docker inspect $containers --format '{{.Image}}')" || return 1
        grep -Fxq -- "$image_id" <<< "$used_images" && return 0
    fi
    names="$(docker image inspect "$tag" --format '{{range .RepoDigests}}{{println .}}{{end}}')" || return 1
    while IFS= read -r name; do
        [[ "$name" =~ ^ghcr\.io/mcnamara84/omxfc-vereinswebseite@sha256:[a-f0-9]{64}$ ]] || continue
        docker image rm "$name" >/dev/null || return 1
    done <<< "$names"
}

cleanup_deployment_retention() {
    local backup_root cutoff directory latest='' id project old_volume new_volume created
    local kept_directory kept_volume volume service tag container configured_image
    local file database_volumes role protected_directories='' excess_directories=''
    local rollback_limit="${OMXFC_ROLLBACK_LIMIT:-0}"
    local -a owned_directories=()
    local -a metadata=()
    local protected_volumes="${OMXFC_APP_VOLUME}" protected_tags='' containers
    backup_root="$STACK_ROOT/.deployment/backups"
    [[ -d "$backup_root" && ! -L "$backup_root" ]] || return 1
    backup_root="$(realpath -- "$backup_root")" || return 1
    [[ "$backup_root" = "$STACK_ROOT/.deployment/backups" ]] || return 1
    cutoff="$(( $(date -u +%s) - 7 * 24 * 60 * 60 ))"
    for file in "${BASE_FILES[@]}"; do
        if [[ "$file" = "$backup_root/"* ]]; then
            id="${file#"$backup_root/"}"; id="${id%%/*}"
            protected_directories+=$'\n'"$backup_root/$id"
        fi
    done

    # Adopt backups produced before retention metadata was introduced, but
    # only when all six exact rollback tags and the owned code volume match.
    # Unknown/manual backups remain untouched.
    for directory in "$backup_root"/*; do
        [[ -d "$directory" && ! -L "$directory" && ! -e "$directory/retention.meta" && -f "$directory/images.yml" && -f "$directory/compose.yml" && -f "$directory/environment" ]] || continue
        id="$(basename "$directory")"
        [[ "$id" =~ ^[0-9]{8}T[0-9]{6}Z$ ]] || continue
        old_volume="$(sed -n 's/^    name: \([a-zA-Z0-9][a-zA-Z0-9_.-]*\)$/\1/p' "$directory/images.yml")" || return 1
        [[ "$old_volume" =~ ^[a-zA-Z0-9][a-zA-Z0-9_.-]*$ ]] || continue
        [[ "$(docker volume inspect "$old_volume" --format '{{ index .Labels "com.docker.compose.project" }}')" = "$PROJECT_NAME" ]] || continue
        [[ "$(docker volume inspect "$old_volume" --format '{{ index .Labels "com.docker.compose.volume" }}')" = app_data ]] || continue
        kept_volume=1
        for service in app queue scheduler db typesense nginx; do
            grep -Fxq -- "    image: ${OMXFC_ROLLBACK_REPOSITORY:-omxfc-rollback}:$id-$service" "$directory/images.yml" || kept_volume=0
        done
        [[ "$kept_volume" = 1 ]] || continue
        created="$(date -u -d "${id:0:4}-${id:4:2}-${id:6:2} ${id:9:2}:${id:11:2}:${id:13:2}" +%s)" || return 1
        printf '%s\n' "$PROJECT_NAME" "$old_volume" "$old_volume" "$created" > "$directory/retention.meta" || return 1
    done

    # The newest rollback set survives even after a long gap between releases.
    for directory in "$backup_root"/*; do
        [[ -d "$directory" && ! -L "$directory" ]] || continue
        id="$(basename "$directory")"
        [[ "$id" =~ ^[0-9]{8}T[0-9]{6}Z$ && -f "$directory/retention.meta" ]] || continue
        mapfile -t metadata < "$directory/retention.meta" || return 1
        [[ "${#metadata[@]}" = 4 && "${metadata[0]}" = "$PROJECT_NAME" ]] || continue
        [[ "${metadata[1]}" =~ ^[a-zA-Z0-9][a-zA-Z0-9_.-]*$ && "${metadata[2]}" =~ ^[a-zA-Z0-9][a-zA-Z0-9_.-]*$ && "${metadata[3]}" =~ ^[0-9]{10}$ ]] || return 1
        latest="$directory"
        owned_directories+=("$directory")
    done
    # An optional limit expires surplus sets before the seven days are over.
    # Directory names are UTC timestamps, so the glob above sorts oldest first.
    if (( rollback_limit > 0 && ${#owned_directories[@]} > rollback_limit )); then
        excess_directories="$(printf '%s\n' "${owned_directories[@]:0:${#owned_directories[@]}-rollback_limit}")"
    fi

    for kept_directory in "$backup_root"/*; do
        [[ -d "$kept_directory" && ! -L "$kept_directory" && -f "$kept_directory/retention.meta" ]] || continue
        mapfile -t metadata < "$kept_directory/retention.meta" || return 1
        [[ "${#metadata[@]}" = 4 && "${metadata[0]}" = "$PROJECT_NAME" ]] || continue
        if [[ "$kept_directory" = "$BACKUP_DIR" || "$kept_directory" = "$latest" ]] || { [[ "${metadata[3]}" -ge "$cutoff" ]] && ! grep -Fxq -- "$kept_directory" <<< "$excess_directories"; } || grep -Fxq -- "$kept_directory" <<< "$protected_directories"; then
            protected_volumes+=$'\n'"${metadata[1]}"$'\n'"${metadata[2]}"
            database_volumes="$(retention_database_volumes "$kept_directory")" || return 1
            protected_volumes+=$'\n'"$database_volumes"
        fi
    done
    containers="$($COMPOSE ps --all --quiet)" || return 1
    for container in $containers; do
        configured_image="$(docker inspect "$container" --format '{{.Config.Image}}')" || return 1
        protected_tags+=$'\n'"$configured_image"
    done

    for directory in "$backup_root"/*; do
        [[ -d "$directory" && ! -L "$directory" && -f "$directory/retention.meta" ]] || continue
        id="$(basename "$directory")"
        [[ "$id" =~ ^[0-9]{8}T[0-9]{6}Z$ ]] || continue
        mapfile -t metadata < "$directory/retention.meta" || return 1
        [[ "${#metadata[@]}" = 4 ]] || continue
        project="${metadata[0]}"; old_volume="${metadata[1]}"; new_volume="${metadata[2]}"; created="${metadata[3]}"
        [[ "$project" = "$PROJECT_NAME" && "$directory" != "$BACKUP_DIR" && "$directory" != "$latest" ]] || continue
        [[ "$created" -lt "$cutoff" ]] || grep -Fxq -- "$directory" <<< "$excess_directories" || continue
        grep -Fxq -- "$directory" <<< "$protected_directories" && continue
        [[ "$(realpath -- "$directory")" = "$backup_root/$id" ]] || return 1

        database_volumes="$(retention_database_volumes "$directory")" || return 1
        # Names have been validated and cannot contain spaces or glob characters.
        for volume in "$old_volume" "$new_volume" $database_volumes; do
            grep -Fxq -- "$volume" <<< "$protected_volumes" && continue
            # Retained legacy backups also keep their original code volume.
            kept_volume=0
            for kept_directory in "$backup_root"/*; do
                [[ "$kept_directory" != "$directory" && -d "$kept_directory" && ! -L "$kept_directory" && ! -f "$kept_directory/retention.meta" ]] || continue
                if [[ -f "$kept_directory/images.yml" ]] && grep -Fxq -- "    name: $volume" "$kept_directory/images.yml"; then
                    kept_volume=1
                fi
            done
            [[ "$kept_volume" = 0 ]] || continue
            # Docker itself refuses removal of a volume referenced by any
            # container, including stopped containers and foreign projects.
            containers="$(docker ps --all --quiet --filter "volume=$volume")" || return 1
            [[ -z "$containers" ]] || continue
            if docker volume inspect "$volume" >/dev/null 2>&1; then
                [[ "$(docker volume inspect "$volume" --format '{{ index .Labels "com.docker.compose.project" }}')" = "$PROJECT_NAME" ]] || return 1
                role="$(docker volume inspect "$volume" --format '{{ index .Labels "com.docker.compose.volume" }}')" || return 1
                if grep -Fxq -- "$volume" <<< "$database_volumes"; then
                    [[ "$role" = db_data || "$role" = deployment_db ]] || return 1
                else
                    [[ "$role" = app_data ]] || return 1
                fi
                docker volume rm "$volume" >/dev/null || return 1
            fi
        done
        for service in app queue scheduler db typesense nginx; do
            tag="${OMXFC_ROLLBACK_REPOSITORY:-omxfc-rollback}:$id-$service"
            grep -Fxq -- "$tag" <<< "$protected_tags" && continue
            if docker image inspect "$tag" >/dev/null 2>&1; then
                release_deployment_image_digests "$tag" "${OMXFC_ROLLBACK_REPOSITORY:-omxfc-rollback}:$id-" || return 1
                docker image rm "$tag" >/dev/null || return 1
            fi
        done
        # Backups contain secrets. Delete only the validated, expired directory
        # after its removable resources have been released successfully.
        rm -rf -- "$directory" || return 1
        echo "Expired deployment rollback set removed: $id"
    done
}
