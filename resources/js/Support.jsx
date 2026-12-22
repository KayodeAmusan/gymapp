import React, { useState, useEffect, useRef } from "react";
import {
    MessagesSquare,
    Send,
    Plus,
    CheckCheck,
    ArrowLeft,
    ShieldCheck,
} from "lucide-react";
import { api } from "./api.js";
import { Brand, roles } from "./Shared.jsx";
import "./support.css";

const labels = {
    chat: "Live chat",
    feedback: "Feedback",
    complaint: "Complaint",
    open: "Awaiting staff",
    replied: "Staff replied",
    resolved: "Resolved",
};
const stamp = (value, zone) =>
    new Date(value.split(".")[0].replace(" ", "T") + "Z").toLocaleString(
        "en-GB",
        { dateStyle: "medium", timeStyle: "short", timeZone: zone },
    );
function useFeed(path, interval, version = 0) {
    const [result, set] = useState({});
    useEffect(() => {
        if (!path) return;
        let live = true,
            timer;
        async function load() {
            clearTimeout(timer);
            if (!live) return;
            if (!document.hidden || !interval) {
                try {
                    const data = await api(path);
                    if (live) set({ path, data });
                } catch (e) {
                    if (live)
                        set((old) => ({
                            path,
                            data: old.path === path ? old.data : null,
                            error: e.message,
                        }));
                }
            }
            if (live && interval) timer = setTimeout(load, interval);
        }
        load();
        return () => {
            live = false;
            clearTimeout(timer);
        };
    }, [path, interval, version]);
    return path && result.path === path ? result : {};
}
export function useWaiting(page) {
    return useFeed("support/waiting", 20000, page).data?.count || 0;
}
function Pager({ data, onPage }) {
    return data?.last_page > 1 ? (
        <div className="split">
            <button
                className="text"
                disabled={data.current_page <= 1}
                onClick={() => onPage(data.current_page - 1)}
            >
                Previous
            </button>
            <small>
                {data.current_page} / {data.last_page}
            </small>
            <button
                className="text"
                disabled={data.current_page >= data.last_page}
                onClick={() => onPage(data.current_page + 1)}
            >
                Next
            </button>
        </div>
    ) : null;
}
function Conversation({ id, guest, staff, zone, created, refresh, back }) {
    const [version, bump] = useState(0),
        [older, prepend] = useState([]),
        [more, setMore] = useState(null);
    const [busy, lock] = useState(false),
        [error, fail] = useState(""),
        [kind, choose] = useState("chat");
    const { data: t, error: pollError } = useFeed(
        id ? "support/" + id : null,
        4000,
        version,
    );
    const log = useRef(null);
    const messages = [...older, ...(t?.messages || [])];
    const last = messages.at(-1)?.id;
    useEffect(() => {
        if (log.current) log.current.scrollTop = log.current.scrollHeight;
    }, [last]);
    async function send(e) {
        e.preventDefault();
        const form = e.currentTarget,
            fields = Object.fromEntries(new FormData(form));
        if (!fields.body.trim() || busy) return;
        lock(true);
        fail("");
        try {
            const r = await api(
                id ? "support/" + id + "/reply" : "support",
                id ? { body: fields.body } : { ...fields, kind },
            );
            form.reset();
            if (!id) created(r.id);
            bump((n) => n + 1);
            refresh();
        } catch (e) {
            fail(e.message);
        } finally {
            lock(false);
        }
    }
    async function resolve() {
        lock(true);
        fail("");
        try {
            await api("support/" + id + "/resolve", { last });
            refresh();
            bump((n) => n + 1);
        } catch (e) {
            fail(e.message);
        } finally {
            lock(false);
        }
    }
    async function earlier() {
        lock(true);
        fail("");
        try {
            const page = await api(
                "support/" + id + "?before=" + messages[0].id,
            );
            prepend([...page.messages, ...older]);
            setMore(page.more);
        } catch (e) {
            fail(e.message);
        } finally {
            lock(false);
        }
    }
    return (
        <section className="panel helpThread">
            <div className="split">
                <h3>
                    {id
                        ? t
                            ? labels[t.kind] + " #" + id
                            : "Opening…"
                        : guest
                          ? "Chat with reception"
                          : "New conversation"}
                </h3>
                {id && (
                    <button className="text" onClick={back}>
                        <ArrowLeft size={16} /> Inbox
                    </button>
                )}
            </div>
            {(error || pollError) && <p role="alert">{error || pollError}</p>}
            {t && (
                <>
                    <div className="split">
                        <small>{labels[t.status]}</small>
                        {staff && t.status === "replied" && (
                            <button
                                disabled={busy}
                                className="text"
                                onClick={resolve}
                            >
                                <CheckCheck size={17} />
                                Mark resolved
                            </button>
                        )}
                    </div>
                    {t.contact && (
                        <p>Follow-up email (unverified) · {t.contact}</p>
                    )}
                    <div
                        className="helpLog"
                        role="log"
                        aria-label="Conversation"
                        ref={log}
                    >
                        {(more ?? t.more) && (
                            <button
                                className="text"
                                disabled={busy}
                                onClick={earlier}
                            >
                                Load older messages
                            </button>
                        )}
                        {messages.map((m) => {
                            const agent = [
                                "super",
                                "admin",
                                "receptionist",
                            ].includes(m.role);
                            return (
                                <div
                                    key={m.id}
                                    className={
                                        "bubble " +
                                        (agent === staff ? "agent" : "")
                                    }
                                >
                                    <small>
                                        {m.name || "Visitor"} ·{" "}
                                        {stamp(m.created_at, zone)}
                                    </small>
                                    <div>{m.body}</div>
                                </div>
                            );
                        })}
                    </div>
                </>
            )}
            {(!id || (t && t.status !== "resolved")) && (
                <form onSubmit={send}>
                    {!id && (
                        <>
                            {!guest && (
                                <label>
                                    Send to
                                    <select
                                        value={kind}
                                        onChange={(e) => choose(e.target.value)}
                                    >
                                        <option value="chat">
                                            Live chat · Reception
                                        </option>
                                        <option value="feedback">
                                            Feedback · Administrators
                                        </option>
                                        <option value="complaint">
                                            Complaint · Administrators
                                        </option>
                                    </select>
                                </label>
                            )}
                            <p>
                                {kind === "chat"
                                    ? "Ask reception about plans, opening hours or visits."
                                    : "Only you and the gym administrators can read this conversation."}
                            </p>
                            {guest && (
                                <>
                                    <p>
                                        Keep this browser session open for
                                        replies. Leave an email if you’d like
                                        reception to follow up after you leave.
                                    </p>
                                    <label>
                                        Follow-up email (optional)
                                        <input
                                            type="email"
                                            name="contact"
                                            maxLength={254}
                                            placeholder="name@example.com"
                                        />
                                    </label>
                                    <label className="helpConsent">
                                        <input
                                            type="checkbox"
                                            required
                                            name="adult"
                                            value="1"
                                        />{" "}
                                        I’m 18 or older and have read the{" "}
                                        <a
                                            href="/privacy"
                                            target="_blank"
                                            rel="noopener"
                                        >
                                            privacy notice
                                        </a>
                                        .
                                    </label>
                                </>
                            )}
                            <small>
                                Demo only. Use fictional details. Leave out
                                payment details, passwords and health
                                information.
                            </small>
                        </>
                    )}
                    <label>
                        {id ? "Reply" : "Message"}
                        <textarea
                            required
                            rows={3}
                            name="body"
                            maxLength={2000}
                            placeholder={
                                id ? "Write a reply…" : "How can we help?"
                            }
                            readOnly={busy}
                        />
                    </label>
                    <button className="primary" disabled={busy}>
                        <Send size={16} />
                        {busy
                            ? "Please wait…"
                            : id
                              ? "Send reply"
                              : "Send message"}
                    </button>
                </form>
            )}
            {t?.status === "resolved" && <p>This conversation is closed.</p>}
        </section>
    );
}
export default function Support({ guest = false, user, zone }) {
    const staff = !guest && user.role !== "member",
        admin = staff && user.role !== "receptionist";
    const [id, select] = useState(null),
        [page, setPage] = useState(1),
        [version, bump] = useState(0),
        [status, filter] = useState(""),
        [kind, category] = useState("");
    const [writing, compose] = useState(guest);
    const { data, error } = useFeed(
        "support?" + new URLSearchParams({ page, status, kind }),
        5000,
        version,
    );
    const list = data?.threads;
    const open = (id) => {
        select(id);
        compose(!id && !staff);
    };
    const refresh = () => bump((n) => n + 1);
    const back = () => {
        select(null);
        compose(false);
    };
    return (
        <div className={"helpDesk " + (guest ? "visitorDesk" : "")}>
            {guest && (
                <div className="split">
                    <Brand />
                    <a href="/">Member sign in</a>
                </div>
            )}
            {!admin && (
                <p className="presence">
                    <i className={data?.online ? "online" : ""} />
                    {!data
                        ? "Checking availability…"
                        : data.online
                          ? "Reception is online"
                          : "Reception is offline · Leave a message for later"}
                </p>
            )}
            <div className={"helpGrid " + (writing || id ? "reading" : "")}>
                <section className="panel helpList">
                    <div className="split">
                        <h3>Inbox</h3>
                        {!staff && (
                            <button className="text" onClick={() => open(null)}>
                                <Plus size={16} />
                                New message
                            </button>
                        )}
                    </div>
                    <div className="helpFilters">
                        <select
                            aria-label="Status"
                            value={status}
                            onChange={(e) => {
                                filter(e.target.value);
                                setPage(1);
                            }}
                        >
                            <option value="">All statuses</option>
                            {["open", "replied", "resolved"].map((k) => (
                                <option key={k} value={k}>
                                    {labels[k]}
                                </option>
                            ))}
                        </select>
                        {admin && (
                            <select
                                aria-label="Type"
                                value={kind}
                                onChange={(e) => {
                                    category(e.target.value);
                                    setPage(1);
                                }}
                            >
                                <option value="">All types</option>
                                <option value="feedback">Feedback</option>
                                <option value="complaint">Complaints</option>
                            </select>
                        )}
                    </div>
                    {error && <p role="alert">{error}</p>}
                    {list?.data.map((row) => (
                        <button
                            key={row.id}
                            className="threadPick"
                            aria-pressed={id === row.id}
                            onClick={() => open(row.id)}
                        >
                            <span>
                                {staff
                                    ? row.name || "Visitor"
                                    : labels[row.kind]}{" "}
                                · #{row.id}
                            </span>
                            <small>
                                {staff ? labels[row.kind] + " · " : ""}
                                {labels[row.status]}
                            </small>
                            <small>{stamp(row.updated_at, zone)}</small>
                        </button>
                    ))}
                    {!list?.data.length && data && (
                        <p>No conversations here yet.</p>
                    )}
                    <Pager data={list} onPage={setPage} />
                </section>
                {id || writing ? (
                    <div>
                        {!id && (
                            <button className="text backInbox" onClick={back}>
                                <ArrowLeft size={16} /> Inbox
                            </button>
                        )}
                        <Conversation
                            key={id || "new"}
                            {...{ id, guest, staff, zone, back, refresh }}
                            created={(i) => {
                                setPage(1);
                                filter("");
                                open(i);
                            }}
                        />
                    </div>
                ) : (
                    <section className="panel helpWelcome">
                        <MessagesSquare size={34} />
                        <h3>
                            {staff
                                ? "Select a conversation"
                                : "How can we help?"}
                        </h3>
                        <p>
                            {staff
                                ? "New messages appear automatically while this inbox is open."
                                : guest
                                  ? "Talk to reception about joining the gym."
                                  : "Chat with reception or send feedback and complaints directly to administrators."}
                        </p>
                        {!staff && (
                            <button
                                className="primary"
                                onClick={() => open(null)}
                            >
                                Start conversation
                            </button>
                        )}
                    </section>
                )}
            </div>
        </div>
    );
}
export function AuditLog() {
    const [filters, set] = useState({
            actor: "",
            date: "",
            action: "",
            page: 1,
        }),
        [version, bump] = useState(0);
    const { data, error } = useFeed(
        "audit?" + new URLSearchParams(filters),
        0,
        version,
    );
    const input = (k) => ({
        value: filters[k],
        onChange: (e) => set({ ...filters, page: 1, [k]: e.target.value }),
    });
    return (
        <section className="panel auditPanel">
            <div className="split">
                <h3>
                    <ShieldCheck size={18} /> Branch activity
                </h3>
                <button className="text" onClick={() => bump((n) => n + 1)}>
                    Refresh
                </button>
            </div>
            <div className="helpFilters">
                <label>
                    Staff
                    <select {...input("actor")}>
                        <option value="">All actors</option>
                        {data?.staff.map((u) => (
                            <option value={u.id} key={u.id}>
                                {u.name} · #{u.id}
                            </option>
                        ))}
                    </select>
                </label>
                <label>
                    Action
                    <select {...input("action")}>
                        <option value="">All actions</option>
                        {data?.actions.map((a) => (
                            <option key={a} value={a}>
                                {a.replaceAll(".", " ")}
                            </option>
                        ))}
                    </select>
                </label>
                <label>
                    Date
                    <input type="date" {...input("date")} />
                </label>
                <button
                    className="text"
                    onClick={() =>
                        set({ actor: "", date: "", action: "", page: 1 })
                    }
                >
                    Clear
                </button>
            </div>
            {error && <p role="alert">{error}</p>}
            {data && (
                <>
                    <p>
                        {data.rows.total} events · {data.zone}
                    </p>
                    {data.rows.data.map((e) => (
                        <div className="auditEntry" key={e.action + ":" + e.id}>
                            <span>
                                <strong>{e.name || "System"}</strong>
                                <small>
                                    {e.actor_id
                                        ? "#" +
                                          e.actor_id +
                                          " · " +
                                          (roles[e.role] || e.role)
                                        : "Automated"}
                                </small>
                            </span>
                            <span>
                                <b>{e.action.replaceAll(".", " ")}</b>
                                <small>
                                    {e.action === "attendance"
                                        ? "Check-in #" + e.id + " · "
                                        : ""}
                                    {e.subject}
                                </small>
                                {Object.entries(e.details).map(([k, v]) => (
                                    <small key={k}>
                                        {k}
                                        {["from", "to"].includes(k)
                                            ? " (minor units)"
                                            : ""}{" "}
                                        · {String(v)}
                                    </small>
                                ))}
                            </span>
                            <small>{stamp(e.created_at, data.zone)}</small>
                        </div>
                    ))}
                    <Pager
                        data={data.rows}
                        onPage={(page) => set({ ...filters, page })}
                    />
                </>
            )}
        </section>
    );
}
