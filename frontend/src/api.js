// One place for all calls to your PHP API.

async function request(path, options = {}) {
    const res = await fetch(`/api/${path}`, {
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        ...options,
    })

    const data = await res.json().catch(() => ({}))

    if (!res.ok) {
        throw new Error(data.error || `Request failed (${res.status})`)
    }

    return data
}

export const api = {
    get: (path) => request(path),

    post: (path, body) =>
        request(path, {
            method: 'POST',
            body: JSON.stringify(body),
        }),

    put: (path, body) =>
        request(path, {
            method: 'PUT',
            body: JSON.stringify(body),
        }),

    del: (path) =>
        request(path, {
            method: 'DELETE',
        }),
}