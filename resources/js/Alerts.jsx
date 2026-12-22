import React, { useState, useEffect } from "react";
import { api } from "./api.js";
import { Mail, MessageSquare, Check } from "lucide-react";
export function ContactOptions({ member, staff }) {
    const [email, setEmail] = useState(member.email_alerts ?? false),
        [sms, setSms] = useState(member.sms_alerts ?? false);
    return (
        <fieldset className="preferences">
            <legend>Membership notifications</legend>
            <input
                type="hidden"
                name="email_alerts"
                value={email ? "1" : "0"}
            />
            <input type="hidden" name="sms_alerts" value={sms ? "1" : "0"} />
            <label className="check">
                <input
                    type="checkbox"
                    checked={email}
                    onChange={(e) => setEmail(e.target.checked)}
                />
                {staff ? "Member agreed to email updates" : "Email updates"}
            </label>
            <label className="check">
                <input
                    type="checkbox"
                    checked={sms}
                    onChange={(e) => setSms(e.target.checked)}
                />
                {staff ? "Member agreed to SMS updates" : "Send me SMS updates"}
            </label>
            <small>
                Payment confirmations, membership updates and reminders. SMS
                requires a Nigerian mobile number. Change preferences in
                Profile.
            </small>
        </fieldset>
    );
}
export function Alerts() {
    const [data, set] = useState(null),
        [err, error] = useState(""),
        [page, next] = useState(1),
        [saved, success] = useState(false),
        [busy, lock] = useState(false),
        [version, refresh] = useState(0);
    useEffect(() => {
        let live = true;
        api("alerts?page=" + page)
            .then((r) => {
                if (live) set(r);
            })
            .catch((e) => error(e.message));
        return () => {
            live = false;
        };
    }, [page, version]);
    async function submit(e) {
        e.preventDefault();
        error("");
        success(false);
        lock(true);
        const form = new FormData(e.currentTarget);
        try {
            await api(
                "alerts",
                {
                    email: form.getAll("email"),
                    sms: form.getAll("sms"),
                    days: Number(form.get("days")),
                    visits: Number(form.get("visits")),
                },
                "PUT",
            );
            success(true);
            refresh((v) => v + 1);
        } catch (e) {
            error(e.message);
        } finally {
            lock(false);
        }
    }
    if (!data) return <p>{err || "Loading preferences…"}</p>;
    return (
        <div className="cols alerts">
            <section className="panel">
                <h3>Member notifications</h3>
                <p>
                    Choose the channels for this branch. Member preferences
                    still apply.
                </p>
                <form onSubmit={submit} onChange={() => success(false)}>
                    <div className="channels">
                        <strong>Event</strong>
                        <span>
                            <Mail size={17} /> Email
                        </span>
                        <span>
                            <MessageSquare size={17} /> SMS
                        </span>
                    </div>
                    {Object.entries(data.topics).map(([id, title]) => (
                        <div className="channels" key={id}>
                            <span>{title}</span>
                            {["email", "sms"].map((c) => (
                                <label key={c}>
                                    <input
                                        aria-label={title + " " + c}
                                        type="checkbox"
                                        name={c}
                                        value={id}
                                        defaultChecked={data.settings[
                                            c
                                        ].includes(id)}
                                    />
                                </label>
                            ))}
                        </div>
                    ))}
                    <div className="pair">
                        <label>
                            Days before expiry
                            <input
                                name="days"
                                type="number"
                                min="1"
                                max="30"
                                required
                                defaultValue={data.settings.days}
                            />
                        </label>
                        <label>
                            Visits remaining
                            <input
                                name="visits"
                                type="number"
                                min="0"
                                max="50"
                                required
                                defaultValue={data.settings.visits}
                            />
                        </label>
                    </div>
                    {err && <p role="alert">{err}</p>}
                    <button disabled={busy} className="primary">
                        <Check />
                        {busy ? "Saving…" : "Save preferences"}
                    </button>
                    {saved && <small role="status">Preferences saved</small>}
                </form>
            </section>
            <div>
                <section className="panel">
                    <h3>Channel settings</h3>
                    {["email", "sms"].map((k) => (
                        <div key={k} className="split channel">
                            <b>{k === "sms" ? "BulkSMS Nigeria" : "Email"}</b>
                            <span
                                className={
                                    "tag " + (data.ready[k] ? "active" : "")
                                }
                            >
                                {data.ready[k] ? "Configured" : "Off"}
                            </span>
                        </div>
                    ))}
                    <small>
                        Server credentials are managed outside the portal.
                        Security emails are separate.
                    </small>
                </section>
                <section className="panel">
                    <div className="split">
                        <h3>Send history</h3>
                        <button
                            className="text"
                            onClick={() => refresh((v) => v + 1)}
                        >
                            Refresh
                        </button>
                    </div>
                    <p>
                        Accepted means the provider received the request.
                        Delivery is unconfirmed.
                    </p>
                    {!data.recent.total && <small>No messages yet.</small>}
                    {data.recent.data.map((row) => (
                        <div key={row.id} className="sub">
                            <div className="split">
                                <b>{data.topics[row.topic]}</b>
                                <span className={"tag " + row.status}>
                                    {row.status}
                                </span>
                            </div>
                            <small>
                                {row.member_no} · {row.channel.toUpperCase()} ·{" "}
                                {new Date(row.created_at).toLocaleString()}
                            </small>
                            {row.reason && <small>{row.reason}</small>}
                            {row.provider_id && (
                                <small>{row.provider_id}</small>
                            )}
                        </div>
                    ))}
                    {data.recent.last_page > 1 && (
                        <div className="actions">
                            <button
                                disabled={page === 1}
                                onClick={() => next(page - 1)}
                            >
                                Previous
                            </button>{" "}
                            {page} / {data.recent.last_page}{" "}
                            <button
                                disabled={page === data.recent.last_page}
                                onClick={() => next(page + 1)}
                            >
                                Next
                            </button>
                        </div>
                    )}
                </section>
            </div>
        </div>
    );
}
