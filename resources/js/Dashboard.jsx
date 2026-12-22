import { Renewals, Visits, Collections, Term } from "./Overview.jsx";
import Support, { AuditLog, useWaiting } from "./Support.jsx";
import { MessagesSquare, ClipboardList } from "lucide-react";
import { Bell } from "lucide-react";
import React, { useState as state, useEffect as effect } from "react";

import {
    ArrowRight,
    ArrowUpRight,
    LayoutGrid,
    Users,
    Layers,
    LogOut,
    UserRound,
    Shield,
    Plus,
    X,
    Search,
    ChevronRight,
    ChevronLeft,
    Activity,
    MapPin,
    IdCard,
    Menu,
    CalendarDays,
    Dumbbell,
} from "lucide-react";

import { api } from "./api.js";
import { ScanLine } from "lucide-react";

import {
    Brand,
    Track,
    Field,
    Profile,
    Form,
    date,
    price,
    roles,
    terms,
    brand,
} from "./Shared.jsx";
import { Palette } from "lucide-react";
import { BrandEditor } from "./BrandEditor.jsx";
import { Alerts } from "./Alerts.jsx";
import { Attendance, MemberPass } from "./Attendance.jsx";
function Status({ s }) {
    return <span className={"tag " + s}>{s || "No plan"}</span>;
}
function Avatar({ m }) {
    return m.photo ? (
        <img className="avatar" alt="" src={"/api/photo/" + m.id} />
    ) : (
        <span className="avatar">
            {m.name
                .split(" ")
                .slice(0, 2)
                .map((n) => n[0])
                .join("")}
        </span>
    );
}
function Roster({ list, open }) {
    return (
        <div className="roster">
            {!list.length && <Empty text="No members to display" />}
            {list.map((m) => (
                <button key={m.id} onClick={() => open(m.id)} className="row">
                    <Avatar m={m} />
                    <span className="grow">
                        <b>{m.name}</b>
                        <small>{m.member_no}</small>
                    </span>
                    <span className="col">{m.current?.plan.name || "—"}</span>
                    <Status s={m.current?.state} />
                    <ChevronRight size={17} />
                </button>
            ))}
        </div>
    );
}
function Empty({ text }) {
    return (
        <div className="empty">
            <Dumbbell size={25} />
            {text}
        </div>
    );
}
function PlanForm({ save }) {
    const [kind, set] = state("period");
    return (
        <Form
            submit="Create plan"
            save={(fd) => {
                const d = Object.fromEntries(fd);
                d.price_minor = Math.round(Number(d.price) * 100);
                return save(d);
            }}
        >
            <Field name="name" title="Plan name" />
            <label>
                Access type
                <select name="kind" onChange={(e) => set(e.target.value)}>
                    <option value="period">Time based</option>
                    <option value="visits">Visit pack</option>
                </select>
            </label>
            {kind === "period" && (
                <div className="pair">
                    <Field
                        title="Duration"
                        type="number"
                        name="duration"
                        min="1"
                        value={1}
                    />
                    <label>
                        Unit
                        <select name="unit" defaultValue="month">
                            {["day", "week", "month", "year"].map((u) => (
                                <option key={u}>{u}</option>
                            ))}
                        </select>
                    </label>
                </div>
            )}
            <Field
                title="Visits"
                name="visit_limit"
                type="number"
                min="1"
                required={kind === "visits"}
                placeholder={
                    kind === "period"
                        ? "Leave blank for unlimited visits"
                        : "Number of visits"
                }
            />
            <Field
                title="Price per plan"
                name="price"
                type="number"
                min="0"
                step="0.01"
            />
            <p>Only administrators can grant a zero-price plan.</p>
        </Form>
    );
}
function Order({ m, plans, save, choice, admin }) {
    const last = m.subscriptions.find(
        (s) => !["cancelled", "pending"].includes(s.state),
    );
    const [id, set] = state(choice || plans[0]?.id);
    const p = plans.find((x) => x.id === +id);
    const kind = !last
        ? "new"
        : (last.plan?.original_plan_id ?? last.plan_id) ==
            (p?.original_plan_id ?? id)
          ? "renew"
          : "";
    if (!p) return <Empty text="No eligible plans available" />;
    if (m.subscriptions.some((s) => s.state === "pending"))
        return (
            <p>
                Cancel the existing pending request before selecting another
                plan.
            </p>
        );
    return (
        <Form
            submit={p.price_minor ? "Request plan" : "Grant plan"}
            save={(fd) =>
                save({
                    plan_id: p.id,
                    change_kind: kind || fd.get("change_kind"),
                    previous_id: last?.id ?? null,
                })
            }
        >
            <label>
                Plan for {m.name}
                <select value={id} onChange={(e) => set(e.target.value)}>
                    {plans.map((x) => (
                        <option key={x.id} value={x.id}>
                            {x.name}
                        </option>
                    ))}
                </select>
            </label>
            <b>
                {price(p)} · {terms(p)}
            </b>
            {!kind && (
                <label>
                    Plan change
                    <select name="change_kind">
                        <option value="upgrade">Upgrade</option>
                        <option value="downgrade">Downgrade</option>
                    </select>
                </label>
            )}
            <p>
                {p.price_minor
                    ? "Confirm your request, then choose how to pay under Subscriptions. Access starts after payment verification."
                    : kind === "renew"
                      ? "Renews the current plan without payment."
                      : "Starts immediately and replaces any active plan without carrying over unused visits."}
            </p>
        </Form>
    );
}
const brands = {
    paystack: "Paystack",
    flutterwave: "Flutterwave",
    cash: "Cash",
    transfer: "Bank transfer",
};
const money = (amount, currency = "NGN") =>
    new Intl.NumberFormat("en-NG", { style: "currency", currency }).format(
        amount / 100,
    );
function PayTools({ sub: s, data, self, pop, save, reload }) {
    const [busy, lock] = state(false),
        [err, issue] = state("");
    const pending = s.payments?.find((p) =>
        ["pending", "review"].includes(p.status),
    );
    const paid = s.payments?.find((p) => p.receipt);
    async function start(g) {
        lock(true);
        issue("");
        try {
            const { url } = await api("subscriptions/" + s.id + "/checkout", {
                provider: g,
            });
            location.assign(url);
        } catch (e) {
            issue(e.message);
        } finally {
            lock(false);
        }
    }
    async function verify() {
        lock(true);
        issue("");
        try {
            const p = await api("payments/" + pending.reference + "/check", {});
            await reload();
            if (p.status === "pending")
                issue("Still awaiting confirmation. Check again shortly.");
        } catch (e) {
            issue(e.message);
        } finally {
            lock(false);
        }
    }
    if (paid)
        return (
            <a
                className="text"
                href={"/api/payments/" + paid.reference + "/receipt"}
            >
                Download receipt ↓
            </a>
        );
    if (s.state !== "pending") return null;
    if (pending?.status === "review")
        return (
            <p>
                Payment under review. Contact reception with reference{" "}
                {pending.reference}. Do not pay again.
            </p>
        );
    return (
        <div className="checkout">
            {s.payments?.[0]?.status === "failed" && (
                <p>
                    Previous checkout unsuccessful. Check for a debit before
                    retrying.
                </p>
            )}
            {pending ? (
                <>
                    <small>{pending.reference}</small>
                    <p>Already paid? Check the payment before continuing.</p>
                </>
            ) : (
                <p>
                    {data.providers.length
                        ? "Choose a payment provider. Collected by " +
                          data.merchant +
                          "."
                        : "Please contact reception to complete payment."}
                </p>
            )}
            <div className="actions">
                {data.providers.includes("flutterwave") &&
                    window.gymTestCheckout && (
                        <p role="note">
                            Flutterwave test mode. Use test payment details
                            only. No real payment is collected. Your email and
                            order details go to Flutterwave.
                        </p>
                    )}
                {data.providers
                    .filter((g) => !pending || pending.provider === g)
                    .map((g) => (
                        <button
                            key={g}
                            disabled={busy}
                            className="primary"
                            onClick={() => start(g)}
                        >
                            {pending ? "Resume" : "Pay with"} {brands[g]}{" "}
                            <ArrowUpRight />
                        </button>
                    ))}
                {pending && (
                    <button
                        disabled={busy}
                        className="secondary"
                        onClick={verify}
                    >
                        Check payment
                    </button>
                )}
                {!self && !pending && (
                    <button
                        className="secondary"
                        onClick={() =>
                            pop(
                                "Record payment",
                                <Form
                                    submit="Record and activate"
                                    save={(fd) =>
                                        save(
                                            "subscriptions/" + s.id + "/manual",
                                            {
                                                ...Object.fromEntries(fd),
                                                amount_minor: Math.round(
                                                    +fd.get("amount") * 100,
                                                ),
                                            },
                                        )
                                    }
                                >
                                    <p>
                                        {s.plan.name} · {price(s.plan)}
                                    </p>
                                    <label>
                                        Method
                                        <select name="provider">
                                            <option value="cash">Cash</option>
                                            <option value="transfer">
                                                Bank transfer
                                            </option>
                                        </select>
                                    </label>
                                    <Field
                                        name="amount"
                                        type="number"
                                        min="0.01"
                                        step="0.01"
                                        title={
                                            "Amount received in " +
                                            s.plan.currency
                                        }
                                    />
                                    <Field
                                        name="evidence"
                                        title="Unique cash slip or bank reference"
                                        minLength={4}
                                    />
                                    <label className="check">
                                        <input
                                            type="checkbox"
                                            name="confirmed"
                                            required
                                        />
                                        I verified receipt of these funds.
                                    </label>
                                </Form>,
                            )
                        }
                    >
                        Record payment
                    </button>
                )}
            </div>
            {err && <p role="alert">{err}</p>}
        </div>
    );
}
function Payments({ data, owner, admin, save, pop, version }) {
    const [report, set] = state(null),
        [page, next] = state(1),
        [err, error] = state("");
    effect(() => {
        let live = true;
        api("payments?page=" + page)
            .then((d) => live && set(d))
            .catch((e) => error(e.message));
        return () => {
            live = false;
        };
    }, [page, version]);
    const currency = data.branch.currency;
    return (
        <>
            {err && <p role="alert">{err}</p>}
            {owner && (
                <section className="panel">
                    <div className="split">
                        <h3>Online checkout</h3>
                        <button
                            className="text"
                            onClick={() =>
                                pop(
                                    "Payment providers",
                                    <Form
                                        submit="Save choices"
                                        save={(fd) =>
                                            save(
                                                "billing/options",
                                                {
                                                    paystack:
                                                        fd.has("paystack"),
                                                    flutterwave:
                                                        fd.has("flutterwave"),
                                                },
                                                "PATCH",
                                            )
                                        }
                                    >
                                        <p>
                                            Enable either provider or both. Only
                                            configured providers appear at
                                            checkout.
                                        </p>
                                        {["paystack", "flutterwave"].map(
                                            (g) => (
                                                <label
                                                    className="check"
                                                    key={g}
                                                >
                                                    <input
                                                        type="checkbox"
                                                        name={g}
                                                        defaultChecked={
                                                            !!+data.branch[g]
                                                        }
                                                    />
                                                    {brands[g]}
                                                </label>
                                            ),
                                        )}
                                    </Form>,
                                )
                            }
                        >
                            Manage providers
                        </button>
                    </div>
                    <p>
                        {data.providers.map((g) => brands[g]).join(" · ") ||
                            "No online providers configured"}{" "}
                        · {data.merchant}
                    </p>
                </section>
            )}
            {report?.totals && (
                <section className="panel">
                    <h3>Net collections</h3>
                    <p>
                        Today · {money(report.totals.today, currency)}
                        <br />
                        This month · {money(report.totals.month, currency)}
                    </p>
                </section>
            )}
            <section className="panel">
                <h3>Payment history</h3>
                {report && !report.rows.total && (
                    <Empty text="No payments yet" />
                )}
                {report?.rows.data.map((p) => {
                    const refunded = p.refunds.reduce(
                        (sum, r) => sum + Number(r.amount_minor),
                        0,
                    );
                    return (
                        <div className="sub" key={p.id}>
                            <div className="split">
                                <b>
                                    {p.subscription.plan.name} · {price(p)}
                                </b>
                                <Status s={p.status} />
                            </div>
                            <p>
                                {brands[p.provider]} · {date(p.created_at)} ·{" "}
                                {p.reference}
                            </p>
                            {refunded > 0 && (
                                <p>Refunded {money(refunded, p.currency)}</p>
                            )}
                            <div className="actions">
                                {p.receipt && (
                                    <a
                                        className="text"
                                        href={
                                            "/api/payments/" +
                                            p.reference +
                                            "/receipt"
                                        }
                                    >
                                        Download receipt ↓
                                    </a>
                                )}
                                {["pending", "failed"].includes(p.status) && (
                                    <button
                                        className="secondary"
                                        onClick={() =>
                                            pop(
                                                "Verify payment",
                                                <Form
                                                    submit="Check with provider"
                                                    save={() =>
                                                        save(
                                                            "payments/" +
                                                                p.reference +
                                                                "/check",
                                                            {},
                                                        )
                                                    }
                                                >
                                                    <p>{p.reference}</p>
                                                </Form>,
                                            )
                                        }
                                    >
                                        Check payment
                                    </button>
                                )}
                                {admin &&
                                    p.receipt &&
                                    refunded < p.amount_minor && (
                                        <button
                                            className="secondary"
                                            onClick={() =>
                                                pop(
                                                    "Record refund",
                                                    <Form
                                                        submit="Record refund"
                                                        save={(fd) =>
                                                            save(
                                                                "payments/" +
                                                                    p.reference +
                                                                    "/refunds",
                                                                {
                                                                    ...Object.fromEntries(
                                                                        fd,
                                                                    ),
                                                                    amount_minor:
                                                                        Math.round(
                                                                            +fd.get(
                                                                                "amount",
                                                                            ) *
                                                                                100,
                                                                        ),
                                                                },
                                                            )
                                                        }
                                                    >
                                                        <p>
                                                            Record an already
                                                            completed refund.
                                                            This action does not
                                                            send money or change
                                                            access. Review the
                                                            subscription
                                                            separately.
                                                        </p>
                                                        <Field
                                                            name="amount"
                                                            type="number"
                                                            min="0.01"
                                                            max={
                                                                (p.amount_minor -
                                                                    refunded) /
                                                                100
                                                            }
                                                            step="0.01"
                                                            title={
                                                                "Refund amount in " +
                                                                p.currency
                                                            }
                                                        />
                                                        <Field
                                                            name="reference"
                                                            title="Refund reference"
                                                        />
                                                        <Field
                                                            name="reason"
                                                            title="Reason"
                                                        />
                                                        <label className="check">
                                                            <input
                                                                type="checkbox"
                                                                required
                                                                name="confirmed"
                                                            />
                                                            I verified that the
                                                            refund was issued.
                                                        </label>
                                                    </Form>,
                                                )
                                            }
                                        >
                                            Record refund
                                        </button>
                                    )}
                            </div>
                        </div>
                    );
                })}
                {report?.rows.last_page > 1 && (
                    <div className="actions">
                        <button
                            disabled={page === 1}
                            onClick={() => next(page - 1)}
                        >
                            Previous
                        </button>
                        {page} / {report.rows.last_page}
                        <button
                            disabled={page === report.rows.last_page}
                            onClick={() => next(page + 1)}
                        >
                            Next
                        </button>
                    </div>
                )}
            </section>
        </>
    );
}

function History({ m, admin, action, ...tools }) {
    return (
        <section className="panel">
            <h3>Subscriptions</h3>
            {!m.subscriptions.length && <Empty text="No subscription yet" />}
            {m.subscriptions.map((s) => (
                <div className="sub" key={s.id}>
                    <div className="split">
                        <b>{s.plan.name}</b>
                        <Status s={s.state} />
                    </div>
                    <p>
                        {price(s.plan)} · {s.payment_status}{" "}
                        {s.state !== "pending" && (
                            <>
                                {" "}
                                · {s.used} used · {s.remaining ?? "Unlimited"}{" "}
                                remaining
                            </>
                        )}
                    </p>
                    {s.starts_at && (
                        <p>
                            {date(s.starts_at)} –{" "}
                            {s.ends_at ? date(s.ends_at) : "No expiry"}
                        </p>
                    )}
                    <div className="actions">
                        <PayTools sub={s} {...tools} />
                        {(s.state === "pending" &&
                        !s.payments?.some((p) =>
                            ["pending", "review"].includes(p.status),
                        )
                            ? ["cancel"]
                            : admin
                              ? {
                                    active: [
                                        "suspend",
                                        ...(s.allowed !== null
                                            ? ["adjust"]
                                            : []),
                                        "cancel",
                                    ],
                                    suspended: ["resume", "cancel"],
                                    scheduled: ["cancel"],
                                    exhausted: ["adjust"],
                                }[s.state] || []
                              : []
                        ).map((a) => (
                            <button
                                key={a}
                                className="secondary"
                                onClick={() => action(a, s)}
                            >
                                {a}
                            </button>
                        ))}
                    </div>
                </div>
            ))}
        </section>
    );
}

export default function Portal({ user: u, onUser }) {
    const self = u.role === "member",
        admin = ["admin", "super"].includes(u.role);
    const [renewalFilter, setRenewalFilter] = state({
        range: 30,
        from: "",
        to: "",
        late: false,
        page: 0,
    });
    const inbox = admin
        ? "Feedback & complaints"
        : self
          ? "Support"
          : "Live chat";
    const [brandSaved, clearSaved] = state(
        !!sessionStorage.getItem("brandSaved"),
    );
    effect(() => {
        sessionStorage.removeItem("brandSaved");
        const t = setTimeout(() => clearSaved(false), 4500);
        return () => clearTimeout(t);
    }, []);
    const [page, tab] = state(
            location.pathname === "/chat"
                ? inbox
                : u.role === "super" && sessionStorage.getItem("brandSaved")
                  ? "Branding"
                  : "Overview",
        ),
        [data, set] = state(null),
        [detail, select] = state(null),
        [people, list] = state(null),
        [team, staff] = state([]),
        [modal, dialog] = state(null),
        [err, error] = state(""),
        [query, search] = state(""),
        [filter, status] = state(""),
        [num, number] = state(1),
        [version, refresh] = state(0),
        [mobile, menu] = state(false);
    effect(() => {
        const ref =
            new URLSearchParams(location.search).get("check") ||
            sessionStorage.getItem("pending-check");
        if (!ref || !/^AU-[a-f0-9-]{36}$/i.test(ref)) return;
        sessionStorage.removeItem("pending-check");
        history.replaceState(null, "", "/");
        api("payments/" + ref + "/check", {})
            .then((p) => {
                refresh((v) => v + 1);
                if (p.status !== "paid")
                    error(
                        "Payment status: " +
                            p.status +
                            ". Check again before paying twice.",
                    );
            })
            .catch((e) => error(e.message));
    }, []);
    function go(p) {
        if (p === "Overview") refresh((v) => v + 1);
        tab(p);
        select(null);
        dialog(null);
        menu(false);
        error("");
        window.scrollTo(0, 0);
    }
    effect(() => {
        let live = true;
        api("overview")
            .then((d) => live && set(d))
            .catch((e) => error(e.message));
        return () => {
            live = false;
        };
    }, [version]);
    effect(() => {
        let live = true;
        const t = setTimeout(async () => {
            try {
                if (page === "Members") {
                    const d = await api(
                        "members?" +
                            new URLSearchParams({
                                q: query,
                                status: filter,
                                page: num,
                            }),
                    );
                    if (live) list(d);
                }
                if (page === "Team") {
                    const d = await api("staff");
                    if (live) staff(d);
                }
            } catch (e) {
                error(e.message);
            }
        }, 220);
        return () => {
            live = false;
            clearTimeout(t);
        };
    }, [query, filter, num, page, version]);
    async function open(id) {
        try {
            const d = await api("members/" + id);
            go("Members");
            select(d);
        } catch (e) {
            error(e.message);
        }
    }
    async function save(path, body, method = "POST") {
        const result = await api(path, body, method);
        if (result.user) onUser(result.user);
        dialog(null);
        refresh((x) => x + 1);
        if (path === "members") await open(result.id);
        else if (detail) await open(detail.id);
        else if (self && path.includes("subscriptions")) go("Overview");
    }
    const waiting = useWaiting(page);
    const nav = [
        ["Overview", LayoutGrid],
        ["Attendance", ScanLine],
        [inbox, MessagesSquare],
        ...(admin ? [["Audit log", ClipboardList]] : []),
        ...(admin ? [["Notifications", Bell]] : []),
        ...(!self ? [["Members", Users]] : []),
        ["Plans", Layers],
        ...(admin || self ? [["Payments", IdCard]] : []),
        ...(self ? [["Profile", UserRound]] : []),
        ...(u.role === "super"
            ? [
                  ["Team", Shield],
                  ["Branding", Palette],
              ]
            : []),
    ];
    const m = self ? data?.member : detail;
    const pop = (title, content) => dialog({ title, content });
    const walk = () =>
        pop(
            "Register a member",
            <Form submit="Register & invite" save={(f) => save("members", f)}>
                <Profile staff />
                <p>We’ll email a secure link to set a password.</p>
            </Form>,
        );
    const order = (id) =>
        pop(
            "Select membership",
            <Order
                m={m}
                choice={id}
                admin={admin}
                plans={data.plans.filter(
                    (x) => x.enabled && (admin || x.price_minor),
                )}
                save={(v) => save("members/" + m.id + "/subscriptions", v)}
            />,
        );
    const action = (a, s) =>
        pop(
            a + " subscription",
            <Form
                submit={"Confirm " + a}
                save={(fd) =>
                    save(
                        "members/" + m.id + "/subscriptions/" + s.id,
                        { ...Object.fromEntries(fd), action: a },
                        "PATCH",
                    )
                }
            >
                <p>
                    {s.plan.name} · {m.name}
                </p>
                {a === "adjust" && (
                    <Field
                        name="delta"
                        title="Visits to add or remove (e.g. -2)"
                        type="number"
                    />
                )}
                <Field name="reason" title="Reason" minLength={3} />
            </Form>,
        );
    const confirm = (title, path, payload) =>
        pop(
            title,
            <Form submit="Confirm" save={() => save(path, payload, "PATCH")}>
                <p>This change takes effect immediately.</p>
            </Form>,
        );
    if (!data)
        return <div className="empty">{err || "Loading your dashboard…"}</div>;
    const head = detail
        ? "Member record"
        : page === "Overview"
          ? self
              ? "My membership"
              : u.role === "receptionist"
                ? "Front desk"
                : "Overview"
          : page === "Plans"
            ? "Membership plans"
            : page;
    return (
        <div className="app">
            <aside className={mobile ? "open" : ""}>
                <Brand />
                <nav>
                    {nav.map(([n, I]) => (
                        <button
                            key={n}
                            className={page === n ? "chosen" : ""}
                            onClick={() => go(n)}
                        >
                            <I size={19} />
                            {n}
                            {n === inbox && waiting > 0 && (
                                <span
                                    className="deskCount"
                                    aria-label={
                                        waiting + " awaiting a response"
                                    }
                                >
                                    {waiting}
                                </span>
                            )}
                        </button>
                    ))}
                </nav>
                <div className="identity">
                    <a
                        href="/privacy"
                        className="ovPrivacy"
                        target="_blank"
                        rel="noopener"
                        style={{
                            color: "inherit",
                            textDecoration: "underline",
                        }}
                    >
                        Privacy &amp; help
                    </a>
                    <b>{u.name}</b>
                    <small>{roles[u.role]}</small>
                    <button
                        onClick={async () => {
                            await api("logout", {});
                            location.assign("/");
                        }}
                    >
                        <LogOut size={17} />
                        Sign out
                    </button>
                </div>
            </aside>
            <main className="workspace">
                <header>
                    <button
                        className="mobile"
                        aria-label="Navigation"
                        onClick={() => menu(!mobile)}
                    >
                        {mobile ? <X /> : <Menu />}
                    </button>
                    <span>
                        <MapPin size={16} />
                        {data?.branch.name}
                    </span>
                    <span>
                        <CalendarDays size={16} />
                        {date(Date.now())}
                    </span>
                </header>
                <div className="content">
                    <div className="split title">
                        <h1>{head}</h1>
                        {brandSaved && page === "Branding" && (
                            <span role="status" className="tag active">
                                Branding saved
                            </span>
                        )}
                        {page === "Plans" && admin && (
                            <button
                                className="primary"
                                onClick={() =>
                                    pop(
                                        "Create plan · " + data.branch.currency,
                                        <PlanForm
                                            save={(d) => save("plans", d)}
                                        />,
                                    )
                                }
                            >
                                <Plus />
                                Create plan
                            </button>
                        )}
                        {!self &&
                            !detail &&
                            ["Overview", "Members"].includes(page) && (
                                <button className="primary" onClick={walk}>
                                    <Plus />
                                    Register member
                                </button>
                            )}
                        {detail && (
                            <button
                                className="secondary"
                                onClick={() => go("Members")}
                            >
                                All members
                            </button>
                        )}
                        {page === "Team" && (
                            <button
                                className="primary"
                                onClick={() =>
                                    pop(
                                        "Invite staff",
                                        <Form
                                            submit="Send invitation"
                                            save={(f) => save("staff", f)}
                                        >
                                            <Field
                                                name="name"
                                                title="Full name"
                                            />
                                            <Field
                                                name="email"
                                                type="email"
                                                title="Email"
                                            />
                                            <label>
                                                Role
                                                <select name="role">
                                                    <option value="receptionist">
                                                        Receptionist
                                                    </option>
                                                    <option value="admin">
                                                        Gym administrator
                                                    </option>
                                                </select>
                                            </label>
                                        </Form>,
                                    )
                                }
                            >
                                Invite staff
                            </button>
                        )}
                    </div>
                    {err && <p role="alert">{err}</p>}
                    {data && (
                        <>
                            {page === "Branding" && u.role === "super" && (
                                <BrandEditor initial={brand} />
                            )}
                            {page === inbox && (
                                <Support user={u} zone={data.branch.timezone} />
                            )}
                            {page === "Audit log" && admin && <AuditLog />}
                            {page === "Notifications" && admin && <Alerts />}
                            {page === "Attendance" && (
                                <Attendance
                                    self={self}
                                    member={m}
                                    changed={() => refresh((v) => v + 1)}
                                />
                            )}
                            {!self && page === "Overview" && (
                                <>
                                    <div className="ovGrid">
                                        <div>
                                            {admin && (
                                                <Renewals
                                                    data={data}
                                                    open={open}
                                                    filter={renewalFilter}
                                                    setFilter={setRenewalFilter}
                                                />
                                            )}
                                            <div className="ovNumbers">
                                                {Object.entries(
                                                    data.metrics,
                                                ).map(([label, n]) => (
                                                    <div key={label}>
                                                        <small>{label}</small>
                                                        <strong>
                                                            {n.toLocaleString()}
                                                        </strong>
                                                    </div>
                                                ))}
                                            </div>
                                            <section className="panel ov">
                                                <div className="ovLine">
                                                    <h3>
                                                        {data.pending} pending
                                                        requests
                                                    </h3>
                                                    <button
                                                        className="text"
                                                        onClick={() => {
                                                            status("pending");
                                                            search("");
                                                            number(1);
                                                            go("Members");
                                                        }}
                                                    >
                                                        Review requests{" "}
                                                        <ArrowRight size={15} />
                                                    </button>
                                                </div>
                                            </section>
                                        </div>
                                        <div>
                                            <button
                                                className="primary ovCheck"
                                                onClick={() => go("Attendance")}
                                            >
                                                <ScanLine />
                                                Check in a member
                                            </button>
                                            <Visits
                                                report={data.visits}
                                                zone={data.branch.timezone}
                                                go={go}
                                            />
                                            {admin && (
                                                <Collections
                                                    data={data}
                                                    go={go}
                                                />
                                            )}
                                        </div>
                                    </div>
                                    <div className="cols">
                                        <section className="panel">
                                            <div className="split">
                                                <h3>Recent members</h3>
                                                <button
                                                    className="text"
                                                    onClick={() =>
                                                        go("Members")
                                                    }
                                                >
                                                    View all
                                                </button>
                                            </div>
                                            <Roster
                                                list={data.recent}
                                                open={open}
                                            />
                                        </section>
                                        <div>
                                            {admin && (
                                                <section className="panel">
                                                    <h3>Recent activity</h3>
                                                    {!data.activity.length && (
                                                        <p>No updates yet.</p>
                                                    )}
                                                    {data.activity.map(
                                                        (a, i) => (
                                                            <div
                                                                key={i}
                                                                className="event"
                                                            >
                                                                <Activity
                                                                    size={16}
                                                                />
                                                                <div>
                                                                    <b>
                                                                        {a.action.replace(
                                                                            ".",
                                                                            " ",
                                                                        )}
                                                                    </b>
                                                                    <small>
                                                                        {a.name}{" "}
                                                                        ·{" "}
                                                                        {
                                                                            a.subject
                                                                        }
                                                                    </small>
                                                                </div>
                                                            </div>
                                                        ),
                                                    )}
                                                </section>
                                            )}
                                        </div>
                                    </div>
                                </>
                            )}
                            {page === "Members" && !detail && (
                                <section className="panel">
                                    <div className="tools">
                                        <label className="find">
                                            <Search size={17} />
                                            <input
                                                type="search"
                                                aria-label="Search members"
                                                value={query}
                                                placeholder="Name, phone, ID or email"
                                                onChange={(e) => {
                                                    search(e.target.value);
                                                    number(1);
                                                }}
                                            />
                                        </label>
                                        <select
                                            aria-label="Filter membership"
                                            value={filter}
                                            onChange={(e) => {
                                                status(e.target.value);
                                                number(1);
                                            }}
                                        >
                                            <option value="">
                                                All memberships
                                            </option>
                                            {[
                                                "active",
                                                "expired",
                                                "pending",
                                                "suspended",
                                            ].map((x) => (
                                                <option key={x}>{x}</option>
                                            ))}
                                        </select>
                                    </div>
                                    {people && (
                                        <>
                                            <Roster
                                                list={people.data}
                                                open={open}
                                            />
                                            <div className="actions">
                                                <button
                                                    className="secondary"
                                                    aria-label="Previous"
                                                    disabled={num <= 1}
                                                    onClick={() =>
                                                        number(num - 1)
                                                    }
                                                >
                                                    <ChevronLeft />
                                                </button>
                                                Page {num} of {people.last_page}
                                                <button
                                                    className="secondary"
                                                    aria-label="Next"
                                                    disabled={
                                                        num >= people.last_page
                                                    }
                                                    onClick={() =>
                                                        number(num + 1)
                                                    }
                                                >
                                                    <ChevronRight />
                                                </button>
                                            </div>
                                        </>
                                    )}
                                </section>
                            )}
                            {m && (detail || page === "Overview") && (
                                <div className="cols">
                                    <div>
                                        <Term
                                            m={m}
                                            data={data}
                                            self={self}
                                            go={go}
                                            order={order}
                                        />
                                        <section className="pass">
                                            <Track />
                                            <div className="split">
                                                <Brand />
                                                <IdCard />
                                            </div>
                                            <div>
                                                <small>{m.member_no}</small>
                                                <h2>{m.name}</h2>
                                                <span>
                                                    {m.current?.plan.name ||
                                                        "No membership selected"}
                                                </span>
                                            </div>
                                        </section>
                                        <Visits
                                            report={
                                                self ? data.visits : m.visits
                                            }
                                            zone={data.branch.timezone}
                                            go={self ? go : null}
                                            personal={self}
                                        />
                                    </div>
                                    <div>
                                        {detail && (
                                            <section className="panel">
                                                <div className="event">
                                                    <Avatar m={m} />
                                                    <h3>{m.name}</h3>
                                                </div>
                                                <p>
                                                    {m.email}
                                                    <br />
                                                    {m.phone}
                                                </p>
                                                <small>Emergency contact</small>
                                                {m.emergency}
                                            </section>
                                        )}
                                        {self && <MemberPass member={m} />}
                                        <History
                                            data={data}
                                            self={self}
                                            pop={pop}
                                            save={save}
                                            reload={async () => {
                                                refresh((x) => x + 1);
                                                if (detail)
                                                    await open(detail.id);
                                            }}
                                            m={m}
                                            admin={admin}
                                            action={action}
                                        />
                                    </div>
                                </div>
                            )}
                            {page === "Profile" && (
                                <section className="panel narrow">
                                    <div className="event">
                                        <Avatar m={m} />
                                        {m.email}
                                    </div>
                                    <Form
                                        submit="Save profile"
                                        save={async (fd) => {
                                            await save("profile", fd);
                                            go("Overview");
                                        }}
                                    >
                                        <Profile member={m} edit />
                                    </Form>
                                </section>
                            )}
                            {page === "Plans" && (
                                <div className="plans">
                                    {!data.plans.length && (
                                        <Empty text="No plans published yet" />
                                    )}
                                    {data.plans.map((p) => (
                                        <section key={p.id} className="panel">
                                            <div className="split">
                                                <Layers />
                                                <Status
                                                    s={
                                                        p.enabled
                                                            ? "available"
                                                            : p.enquiry_only
                                                              ? "enquiry only"
                                                              : "archived"
                                                    }
                                                />
                                            </div>
                                            <h2>{p.name}</h2>
                                            <p>{terms(p)}</p>
                                            <h3>{price(p)}</h3>
                                            {admin &&
                                                (p.enabled ||
                                                    !!p.enquiry_only) && (
                                                    <button
                                                        className="secondary"
                                                        onClick={() =>
                                                            pop(
                                                                "Edit price",
                                                                <Form
                                                                    submit="Save price"
                                                                    save={(
                                                                        fd,
                                                                    ) =>
                                                                        save(
                                                                            "plans/" +
                                                                                p.id +
                                                                                "/price",
                                                                            {
                                                                                previous_price:
                                                                                    p.price_minor,
                                                                                price_minor:
                                                                                    Math.round(
                                                                                        Number(
                                                                                            fd.get(
                                                                                                "price",
                                                                                            ),
                                                                                        ) *
                                                                                            100,
                                                                                    ),
                                                                            },
                                                                            "PATCH",
                                                                        )
                                                                    }
                                                                >
                                                                    <p>
                                                                        {p.name}{" "}
                                                                        Â·{" "}
                                                                        {terms(
                                                                            p,
                                                                        )}
                                                                    </p>
                                                                    <Field
                                                                        title={
                                                                            "New price (" +
                                                                            p.currency +
                                                                            ")"
                                                                        }
                                                                        name="price"
                                                                        type="number"
                                                                        min="0.01"
                                                                        max="999999999.99"
                                                                        step="0.01"
                                                                        value={
                                                                            p.price_minor /
                                                                            100
                                                                        }
                                                                    />
                                                                    <p>
                                                                        The new
                                                                        price
                                                                        applies
                                                                        to new
                                                                        requests.
                                                                        Existing
                                                                        orders
                                                                        keep
                                                                        their
                                                                        original
                                                                        price.
                                                                    </p>
                                                                </Form>,
                                                            )
                                                        }
                                                    >
                                                        Edit price
                                                    </button>
                                                )}

                                            {admin &&
                                                (p.enabled ||
                                                    !!p.enquiry_only) && (
                                                    <button
                                                        className="secondary"
                                                        onClick={() =>
                                                            confirm(
                                                                "Archive " +
                                                                    p.name +
                                                                    "?",
                                                                "plans/" + p.id,
                                                                {},
                                                            )
                                                        }
                                                    >
                                                        Archive plan
                                                    </button>
                                                )}
                                            {self &&
                                                (p.price_minor ? (
                                                    <button
                                                        className="primary"
                                                        onClick={() =>
                                                            order(p.id)
                                                        }
                                                    >
                                                        Choose plan{" "}
                                                        <ArrowRight />
                                                    </button>
                                                ) : (
                                                    <p>
                                                        Ask an administrator to
                                                        enrol.
                                                    </p>
                                                ))}
                                        </section>
                                    ))}
                                </div>
                            )}
                            {page === "Payments" && (
                                <Payments
                                    data={data}
                                    owner={u.role === "super"}
                                    admin={admin}
                                    save={save}
                                    pop={pop}
                                    version={version}
                                />
                            )}
                            {page === "Team" && (
                                <section className="panel">
                                    {team.map((t) => (
                                        <div key={t.id} className="row">
                                            <span className="grow">
                                                <b>{t.name}</b>
                                                <small>
                                                    {roles[t.role]} · {t.email}
                                                </small>
                                            </span>
                                            {t.role !== "super" && (
                                                <button
                                                    className="secondary"
                                                    onClick={() =>
                                                        confirm(
                                                            (t.enabled
                                                                ? "Disable "
                                                                : "Enable ") +
                                                                t.name +
                                                                "?",
                                                            "staff/" + t.id,
                                                            {
                                                                enabled:
                                                                    !t.enabled,
                                                            },
                                                        )
                                                    }
                                                >
                                                    {t.enabled
                                                        ? "Disable"
                                                        : "Enable"}
                                                </button>
                                            )}
                                        </div>
                                    ))}
                                </section>
                            )}
                        </>
                    )}
                </div>
            </main>
            {modal && (
                <dialog
                    ref={(el) => {
                        if (el && !el.open) el.showModal();
                    }}
                    onCancel={() => dialog(null)}
                    aria-label={modal.title}
                >
                    <div className="split">
                        <h2>{modal.title}</h2>
                        <button aria-label="Close" onClick={() => dialog(null)}>
                            <X />
                        </button>
                    </div>
                    {modal.content}
                </dialog>
            )}
        </div>
    );
}
