// แก้ที่เดียว ถ้าเปลี่ยนชื่อโฟลเดอร์ใน htdocs
export const API_BASE = "http://localhost/68704511/php.api";

export function apiFetch(url, options = {}) {
  return fetch(url, { ...options, credentials: "include" });
}
