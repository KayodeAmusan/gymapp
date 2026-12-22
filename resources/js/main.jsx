import React, { useState as state, useEffect as effect } from "react";
import { createRoot } from "react-dom/client";
import { ArrowUpRight } from "lucide-react";
import "./style.css";
import "./branding.css";
import { api } from "./api.js";

import { Brand, Track, Field, Profile, Form, brand } from "./Shared.jsx";
const VisitorChat = React.lazy(() => import("./Support.jsx"));
const loadDashboard = () => import("./Dashboard.jsx");
const Portal = React.lazy(() =>
    loadDashboard().catch(() => ({
        default: () => (
            <div className="empty">
                Dashboard could not load.{" "}
                <button onClick={() => location.reload()}>Retry</button>
            </div>
        ),
    })),
);
function Auth({ onUser }) {
    const [mode, set] = state(
            location.pathname.startsWith("/reset/")
                ? "reset"
                : location.pathname === "/register"
                  ? "register"
                  : "login",
        ),
        [note, say] = state("");
    const login = mode === "login",
        join = mode === "register",
        otp = mode === "challenge";
    const [title, sub, label] = {
        login: [brand.welcome, brand.intro, "Sign in"],
        register: [brand.join, brand.join_intro, "Create account"],
        forgot: [
            "Reset password",
            "Enter the email linked to your account.",
            "Send reset link",
        ],
        reset: [
            "Set a password",
            "Enter your account email and new password.",
            "Save password",
        ],
        challenge: [
            "Check your email",
            "Enter your six-digit staff code within five minutes.",
            "Verify code",
        ],
    }[mode];
    function go(m) {
        say("");
        set(m);
        history.replaceState(null, "", m === "register" ? "/register" : "/");
    }
    return (
        <main className="auth">
            <section className="poster">
                {brand.cover ? (
                    <img alt="" className="cover" src={brand.cover} />
                ) : (
                    <Track />
                )}
                <Brand />
                <div
                    className={
                        brand.tagline.length > 38
                            ? "statement long-title"
                            : "statement"
                    }
                >
                    <small>{brand.portal_label}</small>
                    <div>{brand.tagline}</div>
                </div>
                <div className="edge">
                    {brand.website ? (
                        <a
                            href={brand.website}
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            {brand.footer || brand.name} <ArrowUpRight />
                        </a>
                    ) : (
                        brand.footer
                    )}
                </div>
            </section>
            <section className="entry">
                <div className="authbox">
                    <Brand />
                    <h1>{title}</h1>
                    <p>{sub}</p>
                    <p>
                        <small>
                            Demo · Fictional details only ·{" "}
                            <a
                                href="/privacy"
                                target="_blank"
                                rel="noopener"
                                style={{ textDecoration: "underline" }}
                            >
                                Privacy &amp; help
                            </a>
                        </small>
                    </p>
                    {note && <p className="note">{note}</p>}
                    <Form
                        key={mode}
                        submit={label}
                        save={async (fd) => {
                            if (mode === "reset")
                                fd.set(
                                    "token",
                                    location.pathname.split("/").pop(),
                                );
                            if (login || otp || join)
                                loadDashboard().catch(() => {});
                            let result = await api(mode, fd);
                            if (result.challenge) return set("challenge");
                            if (result.user) {
                                history.replaceState(null, "", "/");
                                return onUser(result.user);
                            }
                            go("login");
                            say(
                                mode === "forgot"
                                    ? "If that email is registered, a link will arrive shortly."
                                    : "Password saved. Sign in to continue.",
                            );
                        }}
                    >
                        {join ? (
                            <Profile />
                        ) : otp ? (
                            <Field
                                title="Verification code"
                                name="code"
                                inputMode="numeric"
                                autoComplete="one-time-code"
                            />
                        ) : (
                            <Field
                                title="Email address"
                                name="email"
                                type="email"
                                placeholder="you@example.com"
                                autoComplete="email"
                            />
                        )}
                        {!otp && mode !== "forgot" && (
                            <Field
                                title="Password"
                                type="password"
                                placeholder={
                                    login
                                        ? "Enter your password"
                                        : "At least 12 characters"
                                }
                                minLength={login ? 1 : 12}
                                name="password"
                                autoComplete={
                                    login ? "current-password" : "new-password"
                                }
                            />
                        )}
                        {(join || mode === "reset") && (
                            <Field
                                title="Confirm password"
                                type="password"
                                name="password_confirmation"
                                autoComplete="new-password"
                            />
                        )}
                        {login && (
                            <button
                                type="button"
                                className="text right"
                                onClick={() => go("forgot")}
                            >
                                Forgot password?
                            </button>
                        )}
                    </Form>
                    <div className="under">
                        <a href="/chat" style={{ color: "var(--link)" }}>
                            Chat with reception
                        </a>
                    </div>
                    <div className="under">
                        {login
                            ? "New to " + brand.name + "? "
                            : join
                              ? "Already a member? "
                              : ""}
                        <button
                            className="text"
                            onClick={() => go(login ? "register" : "login")}
                        >
                            {login ? "Create account" : "Back to sign in"}
                        </button>
                    </div>
                </div>
                <div className="support">
                    {brand.support_email && (
                        <a href={"mailto:" + brand.support_email}>
                            {brand.support_email}
                        </a>
                    )}
                    {brand.phone && <span>{brand.phone}</span>}
                    {brand.address && <span>{brand.address}</span>}
                </div>
            </section>
        </main>
    );
}
const returning = new URLSearchParams(location.search).get("check");
if (returning) sessionStorage.setItem("pending-check", returning);
function App() {
    const [user, set] = state(window.gymGuest ? null : undefined),
        [err, error] = state("");
    effect(() => {
        if (window.gymGuest) return;
        loadDashboard().catch(() => {});
        api("session")
            .then((d) => set(d.user))
            .catch((e) => error(e.message));
    }, []);
    return user === undefined ? (
        <div className="empty">{err || "Opening " + brand.name + "…"}</div>
    ) : user ? (
        <React.Suspense
            fallback={<div className="empty">Opening {brand.name}…</div>}
        >
            <Portal user={user} onUser={set} />
        </React.Suspense>
    ) : location.pathname === "/chat" ? (
        <React.Suspense fallback={<div className="empty">Opening chat…</div>}>
            <VisitorChat guest />
        </React.Suspense>
    ) : (
        <Auth onUser={set} />
    );
}
createRoot(document.querySelector("#root")).render(<App />);
