<?php

declare(strict_types=1);

function holdResponses(string ...$requests): string
{
    return sprintf(<<<'JS'
        () => {
            const requests = %s;
            const loads = [];
            const total = requests.length;
            const open = XMLHttpRequest.prototype.open;
            window.heldResponses = new Promise((resolve) => {
                XMLHttpRequest.prototype.open = function (method, url, ...args) {
                    open.call(this, method, url, ...args);
                    const index = requests.indexOf(`${method} ${new URL(url, location.href).pathname}`);
                    if (index === -1) return;
                    requests.splice(index, 1);
                    if (!requests.length) XMLHttpRequest.prototype.open = open;

                    const send = this.send;
                    this.send = (body) => {
                        const load = this.onload;
                        this.onload = () => {
                            loads.push(load);
                            if (loads.length === total) resolve();
                        };
                        // A finished XHR ignores abort(). Call the abort handler for the held response.
                        this.abort = () => this.onabort();
                        send.call(this, body);
                    };
                };
            });
            window.releaseResponses = () => loads.forEach((load) => load());
        }
        JS, json_encode($requests));
}
