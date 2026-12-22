let csrf = document.querySelector('meta[name="csrf-token"]')?.content;
export async function api(path, data, method = data ? "POST" : "GET") {
    const form = data instanceof FormData;
    const res = await fetch("/api/" + path, {
        method,
        headers: {
            Accept: "application/json",
            "X-CSRF-TOKEN": csrf || "",
            ...(!form && { "Content-Type": "application/json" }),
        },
        body: form ? data : JSON.stringify(data),
    });
    const json = await res.json().catch(() => ({}));
    if (json.csrf) csrf = json.csrf;
    if ([401, 419].includes(res.status)) {
        location.assign("/");
        throw Error("Session expired.");
    }
    if (!res.ok)
        throw Error(
            res.status === 429
                ? "Too many attempts. Wait a minute and try again."
                : Object.values(json.errors || {}).flat()[0] ||
                      json.message ||
                      "Unable to complete the request.",
        );
    return json;
}
