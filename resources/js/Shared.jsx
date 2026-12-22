import { ContactOptions } from "./Alerts.jsx";

import React, { useState as state } from "react";

import { ArrowRight, Eye, EyeOff } from "lucide-react";

const date = (x) =>
    x
        ? new Date(x).toLocaleDateString("en-GB", {
              day: "numeric",
              month: "short",
              year: "numeric",
          })
        : "—";
const price = (p) =>
    p.price_minor
        ? new Intl.NumberFormat("en-NG", {
              style: "currency",
              currency: p.currency,
              minimumFractionDigits: 0,
          }).format(p.price_minor / 100)
        : "Complimentary";
const terms = (p) =>
    p.kind === "visits"
        ? p.visit_limit + " visits"
        : p.duration +
          " " +
          p.unit +
          (p.duration > 1 ? "s" : "") +
          " · " +
          (p.visit_limit ? p.visit_limit + " visits" : "Unlimited");
const roles = {
    super: "Super administrator",
    admin: "Gym administrator",
    receptionist: "Reception",
    member: "Member",
};
import { Identity, theme } from "./BrandEditor.jsx";

const brand = window.gymBrand;
Object.entries(theme(brand)).forEach(([k, v]) =>
    document.body.style.setProperty(k, v),
);
function Brand() {
    return <Identity brand={brand} />;
}
function Track() {
    if (brand.pattern === "solid") return null;
    return (
        <svg
            aria-hidden="true"
            className="track"
            viewBox="0 0 600 800"
            preserveAspectRatio="xMidYMid slice"
        >
            <defs>
                <linearGradient id="lane" x1="0" x2="0.9" y1="0" y2="1">
                    <stop stopColor={brand.secondary} />
                    <stop offset="1" stopColor={brand.accent} />
                </linearGradient>
            </defs>
            <g transform="rotate(-33 300 400)" fill="none">
                {Array.from({ length: 26 }, (_, i) => (
                    <rect
                        key={i}
                        x={-460 - i * 18}
                        y={345 - i * 18}
                        rx={140 + i * 18}
                        width={910 + i * 36}
                        height={345 + i * 36}
                        stroke={
                            i === 8
                                ? "url(#lane)"
                                : i < 8
                                  ? "#ece4cf"
                                  : "#98968b"
                        }
                        strokeWidth={i === 8 ? 32 : 1.5}
                        opacity={i === 8 ? 1 : i < 8 ? 0.7 : 0.34}
                    />
                ))}
            </g>
        </svg>
    );
}
function Field({
    name,
    title,
    type = "text",
    value,
    required = true,
    ...rest
}) {
    const [show, toggle] = state(false);
    return (
        <label>
            {title}
            <span className="control">
                <input
                    {...rest}
                    name={name}
                    defaultValue={value ?? undefined}
                    required={required}
                    type={show ? "text" : type}
                />
                {type === "password" && (
                    <button
                        className="peek"
                        type="button"
                        aria-label={show ? "Hide password" : "Show password"}
                        onClick={() => toggle(!show)}
                    >
                        {show ? <EyeOff /> : <Eye />}
                    </button>
                )}
            </span>
        </label>
    );
}
function Profile({ member = {}, edit = false, staff = false }) {
    return (
        <>
            {!edit && (
                <fieldset className="preferences">
                    <legend>Adults only · 18+</legend>
                    <label className="check">
                        <input
                            name="adult"
                            type="checkbox"
                            required
                            value="1"
                        />
                        {staff
                            ? "I have checked that the member is at least 18."
                            : "I am at least 18 years old."}
                    </label>
                    <label className="check">
                        <input
                            name="privacy_seen"
                            type="checkbox"
                            required
                            value="1"
                        />
                        <span>
                            {staff
                                ? "I provided the member with the "
                                : "I have seen the "}
                            <a
                                href="/privacy"
                                target="_blank"
                                rel="noopener"
                                style={{ textDecoration: "underline" }}
                            >
                                privacy notice
                            </a>
                            .
                        </span>
                    </label>
                    <small>
                        Preview only. Use fictional details. Do not enter health
                        information or biometric data.
                    </small>
                </fieldset>
            )}
            <Field
                title="Full name"
                name="name"
                value={member.name}
                autoComplete="name"
            />
            {!edit && (
                <Field
                    title="Email address"
                    type="email"
                    name="email"
                    autoComplete="email"
                />
            )}
            <Field
                title="Phone number"
                name="phone"
                value={member.phone}
                type="tel"
            />
            <Field
                title="Emergency contact (optional)"
                required={false}
                placeholder="Only with their permission"
                name="emergency"
                value={member.emergency}
            />
            <ContactOptions member={member} staff={staff} />
            {edit && (
                <details>
                    <summary>Optional profile details</summary>
                    <Field
                        title="Date of birth"
                        name="dob"
                        type="date"
                        required={false}
                        value={member.dob}
                    />
                    <Field
                        title="Gender"
                        name="gender"
                        required={false}
                        value={member.gender}
                    />
                    <Field
                        title="Photo · up to 2 MB"
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        name="photo"
                        required={false}
                    />
                </details>
            )}
        </>
    );
}
function Form({ save, children, submit }) {
    const [err, error] = state(""),
        [busy, set] = state(false);
    return (
        <form
            onSubmit={async (e) => {
                e.preventDefault();
                if (busy) return;
                set(true);
                error("");
                try {
                    await save(new FormData(e.currentTarget));
                } catch (e) {
                    error(e.message);
                } finally {
                    set(false);
                }
            }}
        >
            {children}
            {err && <p role="alert">{err}</p>}
            <button className="primary" disabled={busy}>
                {busy ? "Working…" : submit}
                <ArrowRight size={18} />
            </button>
        </form>
    );
}

export { Brand, Track, Field, Profile, Form, date, price, roles, terms, brand };
