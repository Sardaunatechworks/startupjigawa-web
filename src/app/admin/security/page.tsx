"use client";

import React, { useState, useEffect } from "react";
import { AdminTopbar } from "@/components/admin/AdminTopbar";
import { adminApi } from "@/lib/api-client";
import { ShieldCheck, UserPlus } from "lucide-react";

const ROLES = [
  "SUPER_ADMIN",
  "ADMIN",
  "CONTENT_MANAGER",
  "PROGRAM_MANAGER",
  "RESEARCH_EDITOR",
  "COMMUNICATIONS_OFFICER",
  "REVIEWER",
];

interface StaffUser {
  id: string;
  name: string;
  email: string;
  role: string;
  isActive: boolean;
}

interface AuditLogEntry {
  id: string | number;
  createdAt: string;
  userEmail?: string | null;
  action: string;
  entityType: string;
  ipAddress?: string | null;
}

export default function AdminSecurityPage({
  onOpenMobileMenu,
}: {
  onOpenMobileMenu?: () => void;
}) {
  const [users, setUsers] = useState<StaffUser[]>([]);
  const [logs, setLogs] = useState<AuditLogEntry[]>([]);
  const [error, setError] = useState<string | null>(null);
  const [showCreate, setShowCreate] = useState(false);

  const [name, setName] = useState("");
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [role, setRole] = useState("CONTENT_MANAGER");

  const loadData = async () => {
    try {
      const [uRes, lRes] = await Promise.all([
        adminApi.listUsers(),
        adminApi.auditLogs(),
      ]);
      setUsers((uRes.data ?? []) as unknown as StaffUser[]);
      setLogs((lRes.data ?? []) as unknown as AuditLogEntry[]);
      setError(null);
    } catch (err) {
      setError(err instanceof Error ? err.message : "Access restricted or failed to load security data.");
    }
  };

  useEffect(() => {
    let cancelled = false;
    Promise.all([adminApi.listUsers(), adminApi.auditLogs()])
      .then(([uRes, lRes]) => {
        if (cancelled) return;
        setUsers((uRes.data ?? []) as unknown as StaffUser[]);
        setLogs((lRes.data ?? []) as unknown as AuditLogEntry[]);
        setError(null);
      })
      .catch((err) => {
        if (cancelled) return;
        setError(err instanceof Error ? err.message : "Access restricted or failed to load security data.");
      });
    return () => {
      cancelled = true;
    };
  }, []);

  const handleCreateUser = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(null);
    try {
      await adminApi.createUser({ name, email, password, role });
      setName("");
      setEmail("");
      setPassword("");
      setShowCreate(false);
      await loadData();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to create user.");
    }
  };

  return (
    <>
      <AdminTopbar
        title="Staff Users & Audit Logs"
        subtitle="Role-based access control and security event history"
        onOpenMobileMenu={onOpenMobileMenu}
      />

      <main className="p-4 sm:p-6 lg:p-8 space-y-8 max-w-7xl mx-auto w-full">
        {error && (
          <div className="p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs">
            {error}
          </div>
        )}

        <section className="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
          <div className="flex items-center justify-between">
            <h2 className="text-base font-bold text-slate-900 flex items-center gap-2">
              <ShieldCheck className="w-5 h-5 text-[#265728]" />
              <span>Staff Accounts</span>
            </h2>
            <button
              type="button"
              onClick={() => setShowCreate(true)}
              className="inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-[#265728] text-white text-xs font-semibold"
            >
              <UserPlus className="w-4 h-4" />
              <span>Add Staff User</span>
            </button>
          </div>

          <div className="overflow-x-auto">
            <table className="w-full text-left text-xs">
              <thead className="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase">
                <tr>
                  <th className="px-4 py-2.5">Name</th>
                  <th className="px-4 py-2.5">Email</th>
                  <th className="px-4 py-2.5">Role</th>
                  <th className="px-4 py-2.5">Status</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {users.map((u) => (
                  <tr key={u.id}>
                    <td className="px-4 py-2.5 font-semibold text-slate-900">{u.name}</td>
                    <td className="px-4 py-2.5 text-slate-600">{u.email}</td>
                    <td className="px-4 py-2.5 font-mono text-[11px]">{u.role}</td>
                    <td className="px-4 py-2.5">{u.isActive ? "Active" : "Inactive"}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </section>

        <section className="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
          <h2 className="text-base font-bold text-slate-900">Recent Audit Logs</h2>
          <div className="overflow-x-auto">
            <table className="w-full text-left text-xs">
              <thead className="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase">
                <tr>
                  <th className="px-4 py-2.5">Timestamp</th>
                  <th className="px-4 py-2.5">Actor</th>
                  <th className="px-4 py-2.5">Action</th>
                  <th className="px-4 py-2.5">Entity</th>
                  <th className="px-4 py-2.5">IP</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {logs.map((log) => (
                  <tr key={log.id}>
                    <td className="px-4 py-2.5 text-slate-500">{log.createdAt}</td>
                    <td className="px-4 py-2.5 text-slate-800">{log.userEmail || "system"}</td>
                    <td className="px-4 py-2.5 font-mono text-[11px]">{log.action}</td>
                    <td className="px-4 py-2.5 text-slate-600">{log.entityType}</td>
                    <td className="px-4 py-2.5 text-slate-500">{log.ipAddress}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </section>

        {showCreate && (
          <div className="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
            <form
              onSubmit={handleCreateUser}
              className="bg-white rounded-xl max-w-md w-full p-6 space-y-4 shadow-xl"
            >
              <h3 className="text-lg font-bold text-slate-900">Create Staff Account</h3>
              <input
                type="text"
                required
                placeholder="Full Name"
                value={name}
                onChange={(e) => setName(e.target.value)}
                className="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm"
              />
              <input
                type="email"
                required
                placeholder="Official Email"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                className="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm"
              />
              <input
                type="password"
                required
                minLength={12}
                placeholder="Password (min 12 chars)"
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                className="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm"
              />
              <select
                value={role}
                onChange={(e) => setRole(e.target.value)}
                className="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm"
              >
                {ROLES.map((r) => (
                  <option key={r} value={r}>
                    {r}
                  </option>
                ))}
              </select>
              <div className="flex justify-end gap-2">
                <button
                  type="button"
                  onClick={() => setShowCreate(false)}
                  className="px-4 py-2 rounded-lg border border-slate-200 text-xs font-semibold"
                >
                  Cancel
                </button>
                <button
                  type="submit"
                  className="px-4 py-2 rounded-lg bg-[#265728] text-white text-xs font-semibold"
                >
                  Create User
                </button>
              </div>
            </form>
          </div>
        )}
      </main>
    </>
  );
}

