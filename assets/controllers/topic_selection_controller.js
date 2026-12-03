import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['title', 'summary', 'coverage'];
    static values = { url: String, initialCode: String, initialName: String };

    connect() {
        if (this.initialCodeValue) this.load(this.initialCodeValue, this.initialNameValue);
    }

    disconnect() {
        this.request?.abort();
        this.code = null;
    }

    select(event) {
        const node = event.detail?.node;
        const code = node?.data?.code ?? node?.li_attr?.['data-topic-code'];
        this.load(code, node?.data?.name || node?.text);
    }

    async load(code, name) {
        if (!code || code === this.code) return;
        this.code = code;
        this.request?.abort();
        const request = this.request = new AbortController();
        this.titleTarget.textContent = name.trim();
        this.summaryTarget.textContent = `IPTC Media Topic · ${code}`;
        this.coverageTarget.textContent = 'Searching the Pressia tobacco archive…';
        const url = new URL(this.urlValue, window.location.origin);
        url.searchParams.set('code', code);
        try {
            const response = await fetch(url, { signal: request.signal });
            if (!response.ok) throw new Error('Search unavailable');
            const html = await response.text();
            if (!request.signal.aborted) this.coverageTarget.innerHTML = html;
        } catch {
            if (!request.signal.aborted) {
                this.code = null;
                this.coverageTarget.textContent = 'Could not load coverage. Select the topic again to retry.';
            }
        }
    }
}
