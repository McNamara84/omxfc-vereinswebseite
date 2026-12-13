'use strict';

const { EventEmitter } = require('node:events');
const { PassThrough, Readable, Writable } = require('node:stream');
const { buffer } = require('node:stream/consumers');
const tar = require('tar/raw');

function extract(options, files) {
    if (options.sync) return tar.extractSync(options, files);
    if (options.input || options.file) return tar.extract(options, files);

    // npm's bundled pacote pipes a Node stream into tar and waits for extraction.
    const input = new PassThrough();
    // Keep draining the pipe if tar reaches the end marker before pacote does.
    const archive = input.iterator({ destroyOnReturn: false });
    const completion = tar.extract({ ...options, input: archive }, files).then(() => {
        input.resume();
    });
    const output = new Writable({
        write(chunk, encoding, callback) {
            input.write(chunk, encoding, callback);
        },
        final(callback) {
            input.end();
            completion.then(() => callback(), callback);
        },
        destroy(error, callback) {
            input.destroy();
            callback(error);
        },
    });
    completion.catch(error => output.destroy(error));
    output.once('finish', () => output.emit('end'));
    return output;
}

function create(options, files) {
    if (options.sync) return tar.createSync(options, files);
    const archive = tar.create(options, files);
    if (options.file) return archive;

    const stream = Readable.fromWeb(archive);
    stream.concat = () => buffer(stream);
    return stream;
}

function list(options, files) {
    if (options.input || options.file) {
        return options.sync ? tar.listSync(options, files) : tar.list(options, files);
    }

    const { filter, onentry, onEntry = onentry, ...settings } = options;
    const stream = new EventEmitter();
    stream.end = input => {
        try {
            tar.listSync({
                ...settings,
                input,
                onEntry(entry) {
                    const view = Object.assign(new EventEmitter(), entry);
                    let contents;
                    const readContents = () => {
                        contents ??= Buffer.from(entry.bytes());
                        return contents;
                    };
                    view.concat = () => Promise.resolve(readContents());
                    if (filter && !filter(entry.path, view)) return;

                    onEntry?.(view);
                    stream.emit('entry', view);
                    if (view.listenerCount('data')) {
                        view.emit('data', readContents());
                    }
                    view.emit('end');
                },
            }, files);
        } catch (error) {
            stream.emit('error', error);
            return stream;
        }
        stream.emit('end');
        return stream;
    };
    return stream;
}

module.exports = { ...tar, create, c: create, extract, x: extract, list, t: list };
