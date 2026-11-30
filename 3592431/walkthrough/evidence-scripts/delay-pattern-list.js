// QA harness only: delays the Canvas pattern listing GET by the number of
// milliseconds stored in sessionStorage['qa-delay-pattern-list'] (unset = no delay).
(() => {
  const original = window.fetch;
  window.fetch = async function (input, init) {
    const url = typeof input === 'string' ? input : input && input.url;
    const method = (init && init.method) || (input && input.method) || 'GET';
    let delay = 0;
    try {
      delay = Number(sessionStorage.getItem('qa-delay-pattern-list') || 0);
    } catch (e) {}
    if (
      delay > 0 &&
      method.toUpperCase() === 'GET' &&
      url &&
      /\/canvas\/api\/v0\/config\/pattern(\?|$)/.test(url)
    ) {
      await new Promise((r) => setTimeout(r, delay));
    }
    return original.apply(this, arguments);
  };
})();
