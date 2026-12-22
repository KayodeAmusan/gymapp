import React, { useState } from "react";
import {
    ArrowRight,
    ChevronRight,
    CalendarDays,
    Clock3,
    Wallet,
    ScanLine,
} from "lucide-react";
import { price } from "./Shared.jsx";
import "./overview.css";

const instant = (value) =>
    new Date(
        value.includes("T")
            ? value
            : value.replace(" ", "T").split(".")[0] + "Z",
    );
const localDay = (value, zone) =>
    instant(value).toLocaleDateString("sv-SE", { timeZone: zone });
const stamp = (value, zone) =>
    instant(value).toLocaleString("en-GB", {
        timeZone: zone,
        dateStyle: "medium",
        timeStyle: "short",
    });
const delta = (date, today) =>
    Math.round((Date.parse(date) - Date.parse(today)) / 86400000);
function distance(n, late) {
    if (n === 0) return late ? "Expired today" : "Expires today";
    const unit = Math.abs(n) === 1 ? " day" : " days";
    return late ? Math.abs(n) + unit + " ago" : n + unit + " left";
}
function Heading({ icon: Icon, children }) {
    return (
        <h3 className="ovHeading">
            <Icon size={19} aria-hidden="true" />
            {children}
        </h3>
    );
}
export function Renewals({ data, open, filter, setFilter }) {
    const { range, from, to, late, page } = filter;
    const change = (patch) => setFilter({ ...filter, page: 0, ...patch });
    const zone = data.branch.timezone,
        today = localDay(data.as_of, zone);
    const invalid = range === "custom" && from && to && from > to;
    const rows = data.renewals.map((row) => {
        const day = localDay(row.ends_at, zone);
        return {
            ...row,
            day,
            n: delta(day, today),
            expired: instant(row.ends_at) <= instant(data.as_of),
        };
    });
    const upcoming = rows.filter((r) => !r.expired),
        past = rows.filter((r) => r.expired).reverse();
    const matches = (r) =>
        range === "custom"
            ? (!from || r.day >= from) && (!to || r.day <= to)
            : Math.abs(r.n) < Number(range);
    const due = upcoming.filter(matches),
        lapsed = range === "custom" ? past.filter(matches) : past;
    const list = late ? lapsed : due,
        max = Math.max(0, Math.ceil(list.length / 5) - 1),
        index = Math.min(page, max);
    return (
        <section className="panel ov renewal">
            <div className="ovLine">
                <Heading icon={CalendarDays}>Renewals</Heading>
                <div className="ovSegment">
                    {(late ? ["all", "custom"] : [7, 30, "custom"]).map((v) => (
                        <button
                            key={v}
                            aria-pressed={
                                range === v ||
                                (late && v === "all" && range !== "custom")
                            }
                            onClick={() =>
                                change({ range: v === "all" ? 30 : v })
                            }
                        >
                            {v === "custom"
                                ? "Custom"
                                : v === "all"
                                  ? "All dates"
                                  : v + " days"}
                        </button>
                    ))}
                </div>
            </div>
            {range === "custom" && (
                <div className="ovDates">
                    <label>
                        From
                        <input
                            type="date"
                            value={from}
                            onChange={(e) => change({ from: e.target.value })}
                        />
                    </label>
                    <label>
                        Through
                        <input
                            type="date"
                            value={to}
                            onChange={(e) => change({ to: e.target.value })}
                        />
                    </label>
                    <button
                        className="text"
                        onClick={() => change({ from: "", to: "" })}
                    >
                        All dates
                    </button>
                </div>
            )}
            {invalid ? (
                <p role="alert">
                    Choose an end date on or after the start date.
                </p>
            ) : (
                <>
                    <div className="ovTabs">
                        <button
                            aria-pressed={!late}
                            onClick={() => change({ late: false })}
                        >
                            Upcoming <b>{due.length}</b>
                        </button>
                        <button
                            aria-pressed={late}
                            onClick={() => change({ late: true })}
                        >
                            Not renewed <b>{lapsed.length}</b>
                        </button>
                    </div>
                    <div className="ovLine ovHint" aria-live="polite">
                        <span>
                            {late
                                ? "Expired without a replacement"
                                : "Next to expire"}{" "}
                            ·{" "}
                            {range === "custom"
                                ? "Selected dates"
                                : late
                                  ? "All dates"
                                  : "Next " + range + " days"}{" "}
                            · {zone}
                        </span>
                        {list.length > 0 && (
                            <span>
                                {index * 5 + 1}–
                                {Math.min(list.length, index * 5 + 5)} of{" "}
                                {list.length}
                            </span>
                        )}
                    </div>
                    {!list.length && (
                        <p className="ovEmpty">
                            No {late ? "unrenewed" : "upcoming"} memberships in
                            this period.
                            {late && past.length > 0
                                ? " Choose All dates under Custom to see older expiries."
                                : ""}
                        </p>
                    )}
                    {list.slice(index * 5, index * 5 + 5).map((r) => (
                        <button
                            key={r.id}
                            className="ovPerson"
                            onClick={() => open(r.id)}
                        >
                            <span className="ovInitial" aria-hidden="true">
                                {r.name
                                    .split(" ")
                                    .slice(0, 2)
                                    .map((w) => w[0])
                                    .join("")}
                            </span>
                            <span>
                                <strong>{r.name}</strong>
                                <small>
                                    {r.member_no} · {r.plan}
                                </small>
                                {!!Number(r.pending) && (
                                    <small>Payment pending</small>
                                )}
                            </span>
                            <span className="ovEnd">
                                <strong
                                    className={
                                        late
                                            ? "ovLate"
                                            : r.n < 7
                                              ? "ovSoon"
                                              : ""
                                    }
                                >
                                    {distance(r.n, late)}
                                </strong>
                                <small>{stamp(r.ends_at, zone)}</small>
                            </span>
                            <ChevronRight size={16} />
                        </button>
                    ))}
                    {max > 0 && (
                        <div className="ovLine">
                            <button
                                className="text"
                                disabled={!index}
                                onClick={() => change({ page: index - 1 })}
                            >
                                Previous
                            </button>
                            <button
                                className="text"
                                disabled={index === max}
                                onClick={() => change({ page: index + 1 })}
                            >
                                Next
                            </button>
                        </div>
                    )}
                </>
            )}
        </section>
    );
}
export function Visits({ report, zone, go, personal = false }) {
    const [span, setSpan] = useState(7);
    const days = Object.entries(report.days).slice(-span);
    const peak = Math.max(1, ...days.map(([, n]) => n));
    return (
        <section className="panel ov">
            <div className="ovLine">
                <Heading icon={ScanLine}>
                    {personal ? "My visits" : "Attendance"}
                </Heading>
                <select
                    aria-label="Attendance period"
                    value={span}
                    onChange={(e) => setSpan(+e.target.value)}
                >
                    <option value={7}>7 days</option>
                    <option value={30}>30 days</option>
                </select>
            </div>
            <div className="ovMetric">
                {days.reduce((sum, [, n]) => sum + n, 0)}{" "}
                <small>visits in {span} days</small>
            </div>
            <div className="ovBars">
                {days.map(([d, n], i) => {
                    const label = new Date(d + "T12:00Z").toLocaleDateString(
                        "en-GB",
                        {
                            timeZone: "UTC",
                            ...(span === 7
                                ? { weekday: "short" }
                                : { day: "numeric" }),
                        },
                    );
                    return (
                        <div
                            key={d}
                            title={d + " · " + n + " visits"}
                            aria-label={d + " · " + n + " visits"}
                            role="img"
                        >
                            <b>{span === 7 ? n : ""}</b>
                            <i
                                style={{
                                    height: n
                                        ? Math.max(4, (52 * n) / peak)
                                        : 2,
                                    opacity: n ? 1 : 0.25,
                                }}
                            />
                            <small>
                                {span === 7 || i % 5 === 0 ? label : ""}
                            </small>
                        </div>
                    );
                })}
            </div>
            <div className="ovHint">
                {personal
                    ? report.last
                        ? "Last visit · " + stamp(report.last, zone)
                        : "No admissions yet"
                    : "Today · " +
                      days.at(-1)[1] +
                      " admitted · " +
                      report.declined +
                      " declined"}
            </div>
            {report.recent.map((r, i) => (
                <div className="ovLine ovAttempt" key={i}>
                    <span>
                        {personal
                            ? r.method === "qr"
                                ? "QR scan"
                                : "Manual check-in"
                            : r.name || "Unknown visitor"}
                        <small>{stamp(r.occurred_at, zone)}</small>
                    </span>
                    <span className={r.result === "admitted" ? "" : "ovLate"}>
                        {r.result === "admitted"
                            ? "Admitted"
                            : "Declined · " + r.result.replaceAll("_", " ")}
                    </span>
                </div>
            ))}
            {go && (
                <button className="text" onClick={() => go("Attendance")}>
                    Attendance history <ArrowRight size={16} />
                </button>
            )}
        </section>
    );
}
export function Collections({ data, go }) {
    const amount = (n) =>
        new Intl.NumberFormat("en-NG", {
            style: "currency",
            currency: data.branch.currency,
            minimumFractionDigits: 0,
        }).format(n / 100);
    return (
        <section className="panel ov">
            <Heading icon={Wallet}>Net collections</Heading>
            <div className="ovMetric">{amount(data.collections.month)}</div>
            <div className="ovHint">
                This month · {amount(data.collections.today)} today
            </div>
            <button className="text" onClick={() => go("Payments")}>
                View payments <ArrowRight size={16} />
            </button>
        </section>
    );
}
export function Term({ m, data, order, go, self }) {
    const zone = data.branch.timezone;
    const scheduled = m.subscriptions.find((s) => s.state === "scheduled");
    const pending = m.subscriptions.find((s) => s.state === "pending");
    const s =
        m.subscriptions.find((s) =>
            ["active", "suspended"].includes(s.state),
        ) ||
        scheduled ||
        m.subscriptions.find((s) => s.state === "expired") ||
        m.current;
    const next =
        s &&
        data.plans.find(
            (p) =>
                p.enabled &&
                (p.original_plan_id ?? p.id) ===
                    (s.plan.original_plan_id ?? s.plan_id),
        );
    const late = s?.state === "expired";
    const days = s?.ends_at
        ? delta(localDay(s.ends_at, zone), localDay(data.as_of, zone))
        : null;
    const dated = days !== null && ["active", "expired"].includes(s.state);
    const renew =
        next &&
        ["active", "expired", "exhausted"].includes(s.state) &&
        next.price_minor > 0;
    return (
        <section className="panel ov ovTerm">
            <div className="ovLine">
                <Heading icon={Clock3}>Membership</Heading>
                <span className={"tag " + s?.state}>
                    {s?.state || "No plan"}
                </span>
            </div>
            <div className={"ovMetric " + (late ? "ovLate" : "")}>
                {dated
                    ? distance(days, late)
                    : s?.remaining != null
                      ? s.remaining + " visits left"
                      : s?.plan.name || "Choose a plan"}
            </div>
            {dated && (
                <p>
                    {late
                        ? "Expired"
                        : scheduled
                          ? "Current term ends"
                          : "Renew by"}{" "}
                    <strong>{stamp(s.ends_at, zone)}</strong> · {zone}
                </p>
            )}
            {s?.state === "active" && !s.ends_at && (
                <p>No fixed expiry. Renew when your visits run out.</p>
            )}
            {scheduled && (
                <p>
                    Next term confirmed · {scheduled.plan.name}
                    <br />
                    Starts {stamp(scheduled.starts_at, zone)} · Ends{" "}
                    {scheduled.ends_at
                        ? stamp(scheduled.ends_at, zone)
                        : "No fixed date"}
                </p>
            )}
            {pending && (
                <p>
                    Payment pending · {pending.plan.name} ·{" "}
                    {price(pending.plan)}. Review the request below.
                </p>
            )}
            {s?.state === "suspended" && (
                <p>Membership paused. Contact reception for assistance.</p>
            )}
            {!pending && !scheduled && s?.state !== "suspended" && (
                <button
                    className="primary"
                    onClick={() =>
                        renew ? order(next.id) : self ? go("Plans") : order()
                    }
                >
                    {renew
                        ? "Renew · " + price(next)
                        : self
                          ? "Browse plans"
                          : "Assign membership"}
                    <ArrowRight size={17} />
                </button>
            )}
        </section>
    );
}
