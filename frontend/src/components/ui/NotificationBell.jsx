import { useCallback, useEffect, useRef, useState } from "react";
import { useNavigate } from "react-router-dom";
import client from "@/lib/api";

export default function NotificationBell() {
  const [data, setData] = useState({ unread: 0, items: [] });
  const [open, setOpen] = useState(false);
  const box = useRef(null);
  const navigate = useNavigate();

  const load = useCallback(
    () => client.get("/notifications").then((r) => setData(r.data)).catch(() => {}),
    [],
  );

  useEffect(() => {
    load();
    const timer = setInterval(load, 30000); // check every 30 seconds
    return () => clearInterval(timer);
  }, [load]);

  useEffect(() => {
    if (!open) return;
    const close = (e) => {
      if (e.key === "Escape" || (e.type === "mousedown" && !box.current.contains(e.target))) setOpen(false);
    };
    document.addEventListener("mousedown", close);
    document.addEventListener("keydown", close);
    return () => {
      document.removeEventListener("mousedown", close);
      document.removeEventListener("keydown", close);
    };
  }, [open]);

  async function openItem(n) {
    setOpen(false);
    if (!n.read) await client.post(`/notifications/${n.id}/read`).then(load).catch(() => {});
    navigate(n.link);
  }

  const readAll = () => client.post("/notifications/read-all").then(load).catch(() => {});

  return (
    <div ref={box} className="relative">
      <button
        type="button"
        className="relative p-2"
        aria-label={`Notifications, ${data.unread} unread`}
        aria-expanded={open}
        onClick={() => { setOpen(!open); load(); }}
      >
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor"
          strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
          <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10 21a2 2 0 0 0 4 0" />
        </svg>
        {data.unread > 0 && (
          <span className="absolute -right-0.5 -top-0.5 min-w-5 rounded-full bg-red-600 px-1 text-xs font-bold leading-5 text-white">
            {data.unread > 9 ? "9+" : data.unread}
          </span>
        )}
      </button>

      {open && (
        <div className="sheet absolute right-0 z-50 mt-2 w-80 max-w-[85vw] overflow-hidden text-left">
          <div className="flex items-center justify-between gap-3 border-b p-3">
            <p className="font-semibold">Notifications</p>
            {data.unread > 0 && (
              <button type="button" className="link text-sm" onClick={readAll}>Mark all read</button>
            )}
          </div>
          <ul className="max-h-96 overflow-y-auto" style={{ listStyle: "none", margin: 0, padding: 0 }}>
            {data.items.length === 0 && <li className="p-4 text-sm text-muted">No notifications yet.</li>}
            {data.items.map((n) => (
              <li key={n.id} className="border-b">
                <button type="button" className="block w-full p-3 text-left hover:bg-black/5" onClick={() => openItem(n)}>
                  <span className={`block text-sm ${n.read ? "" : "font-bold"}`}>
                    {!n.read && "● "}{n.title}
                  </span>
                  <span className="block text-sm text-muted">{n.body}</span>
                  <span className="block text-xs text-muted">{new Date(n.created_at).toLocaleString()}</span>
                </button>
              </li>
            ))}
          </ul>
        </div>
      )}
    </div>
  );
}
