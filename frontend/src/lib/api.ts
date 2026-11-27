export async function api<T = any>(
  path: string,
  method = "GET",
  body?: unknown,
): Promise<T> {
  const token = sessionStorage.getItem("petcare_token");
  const headers: Record<string, string> = {};
  if (token) headers.Authorization = `Bearer ${token}`;
  if (body && !(body instanceof FormData))
    headers["Content-Type"] = "application/json";
  const r = await fetch(`/api/${path}`, {
    method,
    headers,
    body:
      body instanceof FormData ? body : body ? JSON.stringify(body) : undefined,
  });
  const data = await r
    .json()
    .catch(() => ({ error: { message: "Server tidak dapat dihubungi." } }));
  if (!r.ok) {
    if (r.status === 401 && !path.startsWith("auth/"))
      window.dispatchEvent(new Event("petcare:unauthorized"));
    throw new Error(data.error?.message || "Permintaan gagal.");
  }
  return data.data;
}
export async function downloadFile(id: number, name: string) {
  const r = await fetch(`/api/files/${id}`, {
    headers: {
      Authorization: `Bearer ${sessionStorage.getItem("petcare_token")}`,
    },
  });
  if (!r.ok) throw new Error("Tidak dapat mengunduh berkas.");
  saveBlob(await r.blob(), name);
}
export function saveBlob(blob: Blob, name: string) {
  const a = document.createElement("a");
  a.href = URL.createObjectURL(blob);
  a.download = name;
  a.click();
  setTimeout(() => URL.revokeObjectURL(a.href), 1000);
}
export function csv(rows: Record<string, unknown>[], name: string) {
  const keys = Object.keys(rows[0] || {});
  const cell = (x: unknown) =>
    '"' +
    String(x ?? "")
      .replace(/^[=+@-]/, "' $&")
      .replaceAll('"', '""') +
    '"';
  saveBlob(
    new Blob(
      [
        "\uFEFF" +
          [
            keys.map(cell).join(","),
            ...rows.map((r) => keys.map((k) => cell(r[k])).join(",")),
          ].join("\r\n"),
      ],
      { type: "text/csv;charset=utf-8" },
    ),
    name,
  );
}
export const money = (n: unknown) =>
  new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0,
  }).format(Number(n || 0));
export const dateLabel = (
  d: string,
  opts: Intl.DateTimeFormatOptions = {
    day: "numeric",
    month: "short",
    year: "numeric",
  },
  timezone = "Asia/Jakarta",
) =>
  d
    ? new Intl.DateTimeFormat("id-ID", {
        ...opts,
        timeZone: timezone,
      }).format(
        new Date(
          d.length === 10
            ? d + "T12:00:00+07:00"
            : d.replace(" ", "T") + (d.includes("Z") ? "" : "Z"),
        ),
      )
    : "—";
export const serviceDay = (utc: string, timezone = "Asia/Jakarta") =>
  new Intl.DateTimeFormat("en-CA", { timeZone: timezone }).format(
    new Date(utc.replace(" ", "T") + "Z"),
  );
export const day = (offset = 0) => {
  const d = new Date();
  d.setDate(d.getDate() + offset);
  return new Intl.DateTimeFormat("en-CA", {
    timeZone: "Asia/Jakarta",
    year: "numeric",
    month: "2-digit",
    day: "2-digit",
  }).format(d);
};
