import React, { useState, useEffect, useRef } from "react";
import { QRCodeSVG } from "qrcode.react";
import {
    QrCode,
    CheckCircle2,
    ScanLine,
    Search,
    Camera,
    AlertCircle,
    ArrowRight,
} from "lucide-react";
import { api } from "./api.js";
const reasons = {
    admitted: "Checked in",
    duplicate: "Already checked in",
    invalid_code: "Invalid QR code",
    used_code: "QR code already used",
    expired_code: "QR code expired",
    unknown_member: "Member not found",
    no_plan: "No membership",
    suspended: "Membership suspended",
    expired: "Membership expired",
    pending: "Payment pending",
    unpaid: "Payment required",
    cancelled: "Membership cancelled",
    scheduled: "Membership has not started",
    exhausted: "No visits remaining",
    disabled: "Account disabled",
    replaced: "Plan replaced",
};
const label = (key) => reasons[key] || "Check-in declined";
export function MemberPass({ member }) {
    const [pass, set] = useState(null),
        [seconds, tick] = useState(0),
        [busy, lock] = useState(false),
        [error, fail] = useState("");
    const enabled = member.current?.state === "active";
    async function show() {
        lock(true);
        fail("");
        try {
            const start = Date.now(),
                r = await api("attendance/pass", {});
            set({ ...r, until: start + r.seconds * 1000 });
            tick(
                Math.max(
                    0,
                    Math.floor((start + r.seconds * 1000 - Date.now()) / 1000),
                ),
            );
        } catch (e) {
            fail(e.message);
        } finally {
            lock(false);
        }
    }
    useEffect(() => {
        if (!pass) return;
        const timer = setInterval(
            () =>
                tick(Math.max(0, Math.floor((pass.until - Date.now()) / 1000))),
            500,
        );
        return () => clearInterval(timer);
    }, [pass]);
    if (!enabled) return null;
    return (
        <section className="panel passbox">
            <div className="split">
                <h3>Gym check-in</h3>
                <QrCode />
            </div>
            {pass && seconds > 0 ? (
                <div className="codebox">
                    <QRCodeSVG
                        value={pass.code}
                        level="M"
                        size={220}
                        marginSize={4}
                        title="One-time gym check-in pass"
                    />
                    <b>Expires in {seconds}s</b>
                    <p>Show this code to reception once.</p>
                    <button className="text" onClick={() => set(null)}>
                        Hide code
                    </button>
                </div>
            ) : (
                <>
                    <p>
                        {pass
                            ? "This code has expired."
                            : "Get a single-use code for the reception desk."}
                    </p>
                    <button className="primary" disabled={busy} onClick={show}>
                        <QrCode />
                        {busy
                            ? "Preparing…"
                            : pass
                              ? "Get new code"
                              : "Show QR code"}
                    </button>
                </>
            )}
            {error && <p role="alert">{error}</p>}
        </section>
    );
}
function CameraScan({ scan, cancel }) {
    const video = useRef(null),
        [error, fail] = useState("");
    useEffect(() => {
        let done = false,
            stream,
            timer;
        const stop = () => {
            clearTimeout(timer);
            stream?.getTracks().forEach((t) => t.stop());
        };
        async function start() {
            try {
                if (!navigator.mediaDevices?.getUserMedia) throw Error();
                const { default: decode } = await import("jsqr");
                if (done) return;
                stream = await navigator.mediaDevices.getUserMedia({
                    audio: false,
                    video: {
                        facingMode: { ideal: "environment" },
                        width: { ideal: 960 },
                    },
                });
                if (done) {
                    stop();
                    return;
                }
                const el = video.current;
                el.srcObject = stream;
                await el.play();
                const canvas = document.createElement("canvas"),
                    ctx = canvas.getContext("2d", { willReadFrequently: true });
                function frame() {
                    if (done) return;
                    if (el.readyState >= 2 && el.videoWidth) {
                        const scale = Math.min(1, 800 / el.videoWidth);
                        canvas.width = Math.round(el.videoWidth * scale);
                        canvas.height = Math.round(el.videoHeight * scale);
                        ctx.drawImage(el, 0, 0, canvas.width, canvas.height);
                        const image = ctx.getImageData(
                            0,
                            0,
                            canvas.width,
                            canvas.height,
                        );
                        const hit = decode(
                            image.data,
                            image.width,
                            image.height,
                            { inversionAttempts: "dontInvert" },
                        );
                        if (hit?.data) {
                            stop();
                            scan(
                                /^AU1-[0-9a-f]{48}$/.test(hit.data)
                                    ? hit.data
                                    : "invalid",
                            );
                            return;
                        }
                    }
                    timer = setTimeout(frame, 170);
                }
                frame();
            } catch {
                stop();
                if (!done)
                    fail(
                        "Camera unavailable. Allow camera access on HTTPS, or use member search.",
                    );
            }
        }
        start();
        return () => {
            done = true;
            stop();
        };
    }, []);
    return (
        <div className="scanbox">
            {!error && (
                <video ref={video} muted playsInline aria-label="QR scanner" />
            )}
            <p>{error || "Centre the member’s QR code in the camera view."}</p>
            <button className="secondary" onClick={cancel}>
                Stop scanning
            </button>
        </div>
    );
}
function Desk({ changed }) {
    const [term, type] = useState(""),
        [results, list] = useState(null),
        [error, fail] = useState(""),
        [busy, lock] = useState(false),
        [outcome, show] = useState(null),
        [camera, scan] = useState(false),
        [retry, remember] = useState(null);
    const inFlight = useRef(false);
    async function search(e) {
        e.preventDefault();
        fail("");
        list(null);
        show(null);
        lock(true);
        try {
            list(await api("attendance/search", { query: term }));
        } catch (e) {
            fail(e.message);
        } finally {
            lock(false);
        }
    }
    async function submit(body) {
        if (inFlight.current) return;
        inFlight.current = true;
        lock(true);
        scan(false);
        fail("");
        show(null);
        try {
            if (!body.request_id) body.request_id = crypto.randomUUID();
            const r = await api("attendance/check-in", body);
            remember(null);
            show(r);
            list(null);
            type("");
            changed();
        } catch (e) {
            fail(e.message);
            if (body.request_id) remember(body);
        } finally {
            inFlight.current = false;
            lock(false);
        }
    }
    return (
        <section className="panel desk">
            <div className="split">
                <h3>Check in a member</h3>
                <ScanLine />
            </div>
            {error && <p role="alert">{error}</p>}
            {retry ? (
                <div>
                    <p>
                        Result unconfirmed. Retry the same request to avoid a
                        second visit.
                    </p>
                    <button
                        className="primary"
                        onClick={() => submit(retry)}
                        disabled={busy}
                    >
                        Retry check-in
                    </button>
                </div>
            ) : camera ? (
                <CameraScan
                    cancel={() => scan(false)}
                    scan={(code) => submit({ method: "qr", code })}
                />
            ) : (
                <>
                    {outcome && (
                        <div
                            role="status"
                            className={
                                "outcome " +
                                (outcome.result === "admitted" ? "ok" : "warn")
                            }
                        >
                            {outcome.result === "admitted" ? (
                                <CheckCircle2 />
                            ) : (
                                <AlertCircle />
                            )}
                            <div>
                                <b>{label(outcome.result)}</b>
                                <div>
                                    {[outcome.name, outcome.member_no]
                                        .filter(Boolean)
                                        .join(" · ")}
                                </div>
                                {outcome.result === "admitted" && (
                                    <small>
                                        {outcome.remaining === null
                                            ? "Unlimited visits"
                                            : outcome.remaining +
                                              " visits remaining"}
                                    </small>
                                )}
                                {outcome.replayed && (
                                    <small>
                                        Previous result retrieved. No new visit.
                                    </small>
                                )}
                            </div>
                        </div>
                    )}
                    <div className="deskactions">
                        <button
                            className="primary"
                            disabled={busy}
                            onClick={() => {
                                scan(true);
                                fail("");
                                show(null);
                                list(null);
                            }}
                        >
                            <Camera />
                            Scan QR code
                        </button>
                        <span>or</span>
                        <form onSubmit={search}>
                            <input
                                required
                                aria-label="Find a member"
                                placeholder="Name, phone or member ID"
                                minLength={2}
                                maxLength={160}
                                value={term}
                                onChange={(e) => {
                                    type(e.target.value);
                                    list(null);
                                    show(null);
                                }}
                            />
                            <button className="secondary" disabled={busy}>
                                <Search />
                                Search
                            </button>
                        </form>
                    </div>
                    {busy && <p role="status">Please wait…</p>}
                    {results?.length === 0 && (
                        <p>No matching members in this branch.</p>
                    )}
                    {results?.map((m) => (
                        <div key={m.id} className="row checkrow">
                            {m.photo && (
                                <img
                                    className="avatar"
                                    alt=""
                                    src={"/api/photo/" + m.id}
                                />
                            )}
                            <div className="grow">
                                <b>{m.name}</b>
                                <small>
                                    {m.member_no} · {m.plan || "No plan"} ·{" "}
                                    {m.status || "Inactive"}
                                </small>
                            </div>
                            <button
                                className="primary"
                                disabled={busy}
                                onClick={() =>
                                    submit({
                                        method: "manual",
                                        member_id: m.id,
                                    })
                                }
                            >
                                Check in <ArrowRight />
                            </button>
                        </div>
                    ))}
                    {results?.length === 15 && (
                        <p>Showing 15 matches. Refine your search for more.</p>
                    )}
                </>
            )}
        </section>
    );
}
export function Attendance({ self, member, changed }) {
    const [report, set] = useState(null),
        [day, filter] = useState(""),
        [result, choose] = useState(""),
        [page, next] = useState(1),
        [version, update] = useState(0),
        [error, fail] = useState("");
    useEffect(() => {
        let live = true;
        api("attendance?" + new URLSearchParams({ date: day, result, page }))
            .then((r) => {
                if (live) {
                    set(r);
                    fail("");
                }
            })
            .catch((e) => live && fail(e.message));
        return () => {
            live = false;
        };
    }, [day, result, page, version]);
    return (
        <>
            {self ? (
                <MemberPass member={member} />
            ) : (
                <Desk
                    changed={() => {
                        next(1);
                        update((v) => v + 1);
                        changed();
                    }}
                />
            )}
            {error && <p role="alert">{error}</p>}
            {report && (
                <section className="panel">
                    <div className="split">
                        <h3>{self ? "My visits" : "Check-in history"}</h3>
                        <button
                            className="text"
                            onClick={() => {
                                update((v) => v + 1);
                                changed();
                            }}
                        >
                            Refresh
                        </button>
                    </div>
                    <p>
                        {report.rows.total} matching records · Today · {report.visits} admitted · {report.declined}{" "}
                        declined
                    </p>
                    <div className="visitfilters">
                        <label>
                            Date · {report.zone}
                            <input
                                type="date"
                                value={day}
                                onChange={(e) => {
                                    filter(e.target.value);
                                    next(1);
                                }}
                            />
                        </label>
                        <label>
                            Result
                            <select
                                value={result}
                                onChange={(e) => {
                                    choose(e.target.value);
                                    next(1);
                                }}
                            >
                                <option value="">All attempts</option>
                                <option value="admitted">Admitted</option>
                                <option value="declined">Declined</option>
                            </select>
                        </label>
                    </div>
                    {!report.rows.data.length && <p>No matching visits.</p>}
                    {report.rows.data.map((row) => (
                        <div className="row visitrow" key={row.id}>
                            <div className="grow">
                                <b>
                                    {self
                                        ? row.plan || "Membership"
                                        : row.name || "Unknown visitor"}
                                </b>
                                <small>
                                    {!self && row.member_no
                                        ? row.member_no + " · "
                                        : ""}
                                    {new Date(
                                        row.occurred_at
                                            .replace(" ", "T")
                                            .split(".")[0] + "Z",
                                    ).toLocaleString("en-GB", {
                                        timeZone: report.zone,
                                        dateStyle: "medium",
                                        timeStyle: "short",
                                    })}{" "}
                                    · {row.method === "qr" ? "QR" : "Manual"}
                                </small>
                            </div>
                            <div>
                                <span
                                    className={
                                        "tag " +
                                        (row.result === "admitted"
                                            ? "active"
                                            : "expired")
                                    }
                                >
                                    {label(row.result)}
                                </span>
                                {row.result === "admitted" && (
                                    <small>
                                        {row.remaining === null
                                            ? "Unlimited"
                                            : row.remaining + " left"}
                                    </small>
                                )}
                            </div>
                        </div>
                    ))}
                    {report.rows.last_page > 1 && (
                        <div className="actions">
                            <button
                                disabled={page === 1}
                                onClick={() => next(page - 1)}
                            >
                                Previous
                            </button>
                            Page {page} of {report.rows.last_page}
                            <button
                                disabled={page === report.rows.last_page}
                                onClick={() => next(page + 1)}
                            >
                                Next
                            </button>
                        </div>
                    )}
                </section>
            )}
        </>
    );
}
