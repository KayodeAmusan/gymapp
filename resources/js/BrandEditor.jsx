import React, { useState, useRef, useEffect } from "react";
import { ArrowRight, Check, RotateCcw, ImagePlus } from "lucide-react";
import { api } from "./api.js";
const fonts = {
    system: '"Segoe UI",Arial,sans-serif',
    humanist: '"Trebuchet MS",Verdana,sans-serif',
    serif: "Georgia,serif",
    mono: "Consolas,monospace",
};
const labels = {
    accent: "Buttons",
    secondary: "Highlight",
    sidebar: "Navigation",
    background: "Page",
    surface: "Panels",
    text: "Text",
    link: "Links",
};
const schemes = {
    Ember: [
        "#ff6034",
        "#ff9b62",
        "#171916",
        "#f5f5f1",
        "#ffffff",
        "#191b19",
        "#ad3814",
    ],
    Ocean: [
        "#1258db",
        "#73cafa",
        "#0b2142",
        "#eef3fa",
        "#ffffff",
        "#102542",
        "#104cb5",
    ],
    Forest: [
        "#117554",
        "#83f4c5",
        "#0b322c",
        "#eff6f2",
        "#ffffff",
        "#102d24",
        "#075f45",
    ],
    Midnight: [
        "#cafa61",
        "#71dcb5",
        "#101312",
        "#161b1a",
        "#212827",
        "#f8fbf9",
        "#cafa61",
    ],
    Plum: [
        "#7028a1",
        "#ff80bc",
        "#32174c",
        "#f8f3fc",
        "#ffffff",
        "#271a36",
        "#782395",
    ],
};
function lum(hex) {
    const c = hex
        .slice(1)
        .match(/../g)
        .map((x) => parseInt(x, 16) / 255)
        .map((x) => (x <= 0.04045 ? x / 12.92 : ((x + 0.055) / 1.055) ** 2.4));
    return c[0] * 0.2126 + c[1] * 0.7152 + c[2] * 0.0722;
}
const ink = (hex) => (lum(hex) > 0.179 ? "#000000" : "#ffffff");
const ratio = (a, b) =>
    (Math.max(lum(a), lum(b)) + 0.05) / (Math.min(lum(a), lum(b)) + 0.05);
export function theme(b) {
    return {
        ...Object.fromEntries(Object.keys(labels).map((k) => ["--" + k, b[k]])),
        "--on-accent": ink(b.accent),
        "--on-nav": ink(b.sidebar),
        "--type": fonts[b.font],
        "--radius": { sharp: "2px", soft: "14px", round: "25px" }[b.radius],
        "--button-radius": { sharp: "2px", soft: "9px", round: "28px" }[
            b.radius
        ],
    };
}
export function Identity({ brand: b }) {
    return (
        <div className="brand">
            {b.logo ? (
                <img src={b.logo} alt={b.logo_only ? b.name : ""} />
            ) : (
                <svg
                    viewBox="0 0 40 40"
                    width="36"
                    height="36"
                    aria-hidden="true"
                    fill="currentColor"
                >
                    <path d="M9 3h30l-5 9H4zM6 16h29l-5 9H1zM6 29h24l-5 9H1z" />
                </svg>
            )}
            {(!b.logo_only || !b.logo) && <span>{b.name}</span>}
        </div>
    );
}
function Swatch({ value, title, update }) {
    const [draft, set] = useState(value);
    useEffect(() => set(value), [value]);
    return (
        <div className="swatch">
            <label>
                {title}
                <span>
                    <input
                        aria-label={title + " colour picker"}
                        type="color"
                        value={value}
                        onChange={(e) => update(e.target.value)}
                    />
                    <input
                        aria-label={title + " hex"}
                        required
                        pattern="#[a-fA-F0-9]{6}"
                        value={draft}
                        maxLength={7}
                        onChange={(e) => {
                            set(e.target.value);
                            if (/^#[0-9a-f]{6}$/i.test(e.target.value))
                                update(e.target.value);
                        }}
                    />
                </span>
            </label>
        </div>
    );
}
export function BrandEditor({ initial }) {
    const [b, set] = useState(initial),
        [tab, choose] = useState("Identity"),
        [busy, lock] = useState(false),
        [err, error] = useState(""),
        [dirty, touch] = useState(false);
    const files = useRef({}),
        urls = useRef({});
    useEffect(
        () => () => Object.values(urls.current).forEach(URL.revokeObjectURL),
        [],
    );
    function edit(key, value) {
        set((s) => ({ ...s, [key]: value }));
        touch(true);
        error("");
    }
    function upload(key, f) {
        if (f && f.size > 3072 * 1024) {
            error("Choose an image up to 3 MB.");
            return;
        }
        if (urls.current[key]) URL.revokeObjectURL(urls.current[key]);
        files.current[key] = f;
        urls.current[key] = f ? URL.createObjectURL(f) : null;
        edit(key, urls.current[key]);
    }
    const contrast = ["text", "link"].some((k) =>
        ["background", "surface"].some((bg) => ratio(b[k], b[bg]) < 4.5),
    );
    async function save(reset) {
        if (
            reset &&
            !confirm("Restore Soho24 Gym defaults and remove custom images?")
        )
            return;
        const fd = new FormData();
        fd.set("revision", initial.revision);
        if (reset) fd.set("reset", "1");
        else {
            for (const [k, v] of Object.entries(b)) {
                if (["cover", "favicon", "logo"].includes(k)) continue;
                fd.set(k, typeof v === "boolean" ? Number(v) : (v ?? ""));
            }
            for (const [k, f] of Object.entries(files.current)) {
                if (f) fd.set(k, f);
                else fd.set("remove_" + k, "1");
            }
        }
        lock(true);
        error("");
        try {
            await api("branding", fd);
            sessionStorage.setItem("brandSaved", "1");
            location.assign("/");
        } catch (e) {
            error(e.message);
            lock(false);
        }
    }
    function field(k, label, max, required = false, type = "text") {
        const props = {
            value: b[k] ?? "",
            maxLength: max,
            required,
            onChange: (e) => edit(k, e.target.value),
        };
        return (
            <label>
                {label}
                {k === "tagline" ? (
                    <textarea {...props} rows={2} />
                ) : (
                    <input {...props} type={type} />
                )}
            </label>
        );
    }
    function select(k, label, options) {
        return (
            <label>
                {label}
                <select value={b[k]} onChange={(e) => edit(k, e.target.value)}>
                    {options.map((x) => (
                        <option value={x} key={x}>
                            {x[0].toUpperCase() + x.slice(1)}
                        </option>
                    ))}
                </select>
            </label>
        );
    }
    return (
        <div className="brand-grid">
            <form
                className="panel brand-form"
                onSubmit={(e) => {
                    e.preventDefault();
                    save(false);
                }}
            >
                <div className="brand-tabs">
                    {["Identity", "Colours", "Content", "Contact"].map((t) => (
                        <button
                            key={t}
                            type="button"
                            aria-pressed={tab === t}
                            onClick={() => choose(t)}
                        >
                            {t}
                        </button>
                    ))}
                </div>
                {tab === "Identity" && (
                    <>
                        {field("name", "Gym name", 44, true)}
                        {Object.entries({
                            logo: "Logo",
                            favicon: "Browser icon",
                            cover: "Sign-in photo",
                        }).map(([k, title]) => (
                            <div className="asset-row" key={k}>
                                <div className="upload-icon">
                                    {b[k] ? (
                                        <img src={b[k]} alt="" />
                                    ) : (
                                        <ImagePlus size={20} />
                                    )}
                                </div>
                                <label>
                                    {title}
                                    <input
                                        type="file"
                                        accept="image/jpeg,image/png,image/webp"
                                        onChange={(e) => {
                                            if (e.target.files[0])
                                                upload(k, e.target.files[0]);
                                            e.target.value = "";
                                        }}
                                    />
                                </label>
                                {b[k] && (
                                    <button
                                        type="button"
                                        className="text"
                                        onClick={() => upload(k, null)}
                                    >
                                        Remove
                                    </button>
                                )}
                            </div>
                        ))}
                        <small>
                            PNG, JPEG or WebP · up to 3 MB and 3200 × 3200
                            pixels. Images are public.
                        </small>
                        {b.logo && (
                            <label className="check">
                                <input
                                    type="checkbox"
                                    checked={b.logo_only}
                                    onChange={(e) =>
                                        edit("logo_only", e.target.checked)
                                    }
                                />
                                Use the logo without the gym name
                            </label>
                        )}
                        <div className="pair">
                            {select("font", "Typeface", Object.keys(fonts))}
                            {select("radius", "Corners", [
                                "sharp",
                                "soft",
                                "round",
                            ])}
                        </div>
                        {select("pattern", "Background artwork", [
                            "track",
                            "solid",
                        ])}
                    </>
                )}
                {tab === "Colours" && (
                    <>
                        <h3>Colour presets</h3>
                        <div className="presets">
                            {Object.entries(schemes).map(([key, values]) => (
                                <button
                                    type="button"
                                    key={key}
                                    onClick={() => {
                                        set({
                                            ...b,
                                            ...Object.fromEntries(
                                                Object.keys(labels).map(
                                                    (k, i) => [k, values[i]],
                                                ),
                                            ),
                                        });
                                        touch(true);
                                        error("");
                                    }}
                                >
                                    <i
                                        style={{
                                            background:
                                                "linear-gradient(120deg," +
                                                values[2] +
                                                " 50%," +
                                                values[0] +
                                                " 50%)",
                                        }}
                                    />
                                    {key}
                                </button>
                            ))}
                        </div>
                        <div className="palette">
                            {Object.entries(labels).map(([k, v]) => (
                                <Swatch
                                    key={k}
                                    title={v}
                                    value={b[k]}
                                    update={(x) => edit(k, x)}
                                />
                            ))}
                        </div>
                        <small>
                            Button and navigation labels switch automatically
                            between black and white.
                        </small>
                    </>
                )}
                {tab === "Content" && (
                    <>
                        {field("portal_label", "Portal label", 32, true)}
                        {field("tagline", "Headline", 72, true)}
                        {field("welcome", "Sign-in heading", 50, true)}
                        {field("intro", "Sign-in message", 140)}
                        {field("join", "Registration heading", 50, true)}
                        {field("join_intro", "Registration message", 140)}
                        {field("footer", "Footer credit", 90)}
                        {field("receipt_note", "Receipt note", 160)}
                    </>
                )}
                {tab === "Contact" && (
                    <>
                        <p>
                            These details appear publicly and on new receipts.
                        </p>
                        {field("website", "Website (HTTPS)", 220, false, "url")}
                        {field(
                            "support_email",
                            "Support email",
                            150,
                            false,
                            "email",
                        )}
                        {field("phone", "Contact phone", 35, false, "tel")}
                        {field("address", "Address", 160)}
                    </>
                )}
                {contrast && (
                    <p role="alert">
                        Choose text and link colours with at least 4.5:1
                        contrast against the page and panels.
                    </p>
                )}
                {err && <p role="alert">{err}</p>}
                <div className="split">
                    <button
                        className="text"
                        type="button"
                        disabled={busy}
                        onClick={() => save(true)}
                    >
                        <RotateCcw size={15} />
                        Restore defaults
                    </button>
                    <button
                        className="primary"
                        disabled={busy || !dirty || contrast}
                    >
                        <Check size={16} />
                        {busy ? "Saving…" : "Save branding"}
                    </button>
                </div>
            </form>
            <section className="live">
                <h3>Live preview</h3>
                <p>Save to apply across the portal.</p>
                <div className="sample" style={theme(b)}>
                    <div className="sample-cover">
                        {b.cover ? (
                            <img className="cover" src={b.cover} alt="" />
                        ) : (
                            b.pattern === "track" && (
                                <div className="mini-track" />
                            )
                        )}
                        <Identity brand={b} />
                        <div>
                            <small>{b.portal_label}</small>
                            <strong>{b.tagline}</strong>
                        </div>
                    </div>
                    <div className="sample-panel">
                        <h2>{b.welcome}</h2>
                        <p>{b.intro}</p>
                        <span className="primary">
                            Sign in <ArrowRight size={16} />
                        </span>
                        <div>{b.join}</div>
                    </div>
                    <small>
                        {[b.phone, b.support_email, b.address, b.footer]
                            .filter(Boolean)
                            .join(" · ")}
                    </small>
                </div>
            </section>
        </div>
    );
}
