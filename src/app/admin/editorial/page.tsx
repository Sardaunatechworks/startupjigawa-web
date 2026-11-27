"use client";

import React, { useState, useEffect, useCallback } from "react";
import { AdminTopbar } from "@/components/admin/AdminTopbar";
import { adminApi } from "@/lib/api-client";
import { Plus, Archive, CheckCircle2, FileText } from "lucide-react";

const EDITORIAL_RESOURCES = [
  { key: "labs", label: "Innovation Labs", titleField: "name", summaryField: "tagline" },
  { key: "products", label: "Products", titleField: "name", summaryField: "tagline" },
  { key: "sectors", label: "Development Sectors", titleField: "name", summaryField: "tagline" },
  { key: "impact-metrics", label: "Impact Metrics (MEL)", titleField: "name", summaryField: "display_value" },
  { key: "impact-stories", label: "Impact Stories", titleField: "title", summaryField: "summary" },
  { key: "publications", label: "Research & Publications", titleField: "title", summaryField: "summary" },
  { key: "posts", label: "News & Posts", titleField: "title", summaryField: "excerpt" },
  { key: "events", label: "Events", titleField: "title", summaryField: "summary" },
  { key: "pages", label: "CMS Pages", titleField: "title", summaryField: "slug" },
] as const;

type ResourceKey = (typeof EDITORIAL_RESOURCES)[number]["key"];

export default function AdminEditorialPage({
  onOpenMobileMenu,
}: {
  onOpenMobileMenu?: () => void;
}) {
  const [activeResource, setActiveResource] = useState<ResourceKey>("posts");
  const [items, setItems] = useState<Record<string, unknown>[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [showModal, setShowModal] = useState(false);

  const [title, setTitle] = useState("");
  const [summary, setSummary] = useState("");
  const [category, setCategory] = useState("General");

  const meta = EDITORIAL_RESOURCES.find((r) => r.key === activeResource)!;
  const statusCol = activeResource === "impact-metrics" ? "verification_status" : activeResource === "pages" ? "status" : "editorial_status";

  const loadItems = useCallback(async () => {
    try {
      const res = await adminApi.list<Record<string, unknown>>(activeResource);
      setItems(res.data ?? []);
      setError(null);
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to load records.");
      setItems([]);
    } finally {
      setLoading(false);
    }
  }, [activeResource]);

  useEffect(() => {
    let cancelled = false;
    adminApi
      .list<Record<string, unknown>>(activeResource)
      .then((res) => {
        if (cancelled) return;
        setItems(res.data ?? []);
        setError(null);
      })
      .catch((err) => {
        if (cancelled) return;
        setError(err instanceof Error ? err.message : "Failed to load records.");
        setItems([]);
      })
      .finally(() => {
        if (!cancelled) setLoading(false);
      });
    return () => {
      cancelled = true;
    };
  }, [activeResource]);

  const handleStatusChange = async (id: string, nextStatus: string) => {
    try {
      await adminApi.update(activeResource, id, { [statusCol]: nextStatus });
      await loadItems();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Permission denied or update failed.");
    }
  };

  const handleArchive = async (id: string) => {
    if (!confirm("Archive this item?")) return;
    try {
      await adminApi.archive(activeResource, id);
      await loadItems();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to archive record.");
    }
  };

  const handleCreate = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(null);
    try {
      const payload: Record<string, unknown> = {
        [meta.titleField]: title.trim(),
        [statusCol]: activeResource === "impact-metrics" ? "PENDING" : "DRAFT",
      };

      if (activeResource === "labs" || activeResource === "products") {
        payload.tagline = summary.trim();
        payload.description = summary.trim();
      } else if (activeResource === "sectors") {
        payload.tagline = summary.trim();
        payload.overview = summary.trim();
      } else if (activeResource === "impact-metrics") {
        payload.category = category;
        payload.display_value = summary.trim();
        payload.unit = "verified units";
      } else if (activeResource === "posts") {
        payload.excerpt = summary.trim();
        payload.content = summary.trim();
        payload.category = category;
        payload.author_name = "Editorial Team";
      } else if (activeResource === "events") {
        payload.summary = summary.trim();
        payload.type = category;
        payload.start_date_time = new Date().toISOString().slice(0, 19).replace("T", " ");
      } else if (activeResource === "publications") {
        payload.summary = summary.trim();
        payload.category = category;
        payload.authors_json = ["Startup Jigawa Research"];
      } else if (activeResource === "impact-stories") {
        payload.summary = summary.trim();
        payload.challenge = summary.trim();
        payload.intervention = summary.trim();
        payload.participants = "Verified participants";
        payload.solution = summary.trim();
        payload.outcome = summary.trim();
      }

      await adminApi.create(activeResource, payload);
      setTitle("");
      setSummary("");
      setShowModal(false);
      await loadItems();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Creation failed.");
    }
  };

  return (
    <>
      <AdminTopbar
        title="Editorial & Content Hub"
        subtitle="Manage Labs, Products, Sectors, MEL Impact, Publications, News, Events, and Pages"
        onOpenMobileMenu={onOpenMobileMenu}
      />

      <main className="p-4 sm:p-6 lg:p-8 space-y-6 max-w-7xl mx-auto w-full">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div className="flex flex-wrap gap-2">
            {EDITORIAL_RESOURCES.map((res) => (
              <button
                key={res.key}
                type="button"
                onClick={() => setActiveResource(res.key)}
                className={`px-3 py-1.5 rounded-lg text-xs font-semibold border transition-colors ${
                  activeResource === res.key
                    ? "bg-[#265728] text-white border-[#265728]"
                    : "bg-white text-slate-700 border-slate-200 hover:border-slate-300"
                }`}
              >
                {res.label}
              </button>
            ))}
          </div>
          <button
            type="button"
            onClick={() => setShowModal(true)}
            className="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#265728] hover:bg-[#1b411d] text-white text-xs font-semibold"
          >
            <Plus className="w-4 h-4" />
            <span>New {meta.label}</span>
          </button>
        </div>

        {error && (
          <div className="p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs">
            {error}
          </div>
        )}

        <div className="bg-white rounded-xl border border-slate-200 overflow-hidden">
          {loading ? (
            <div className="p-8 text-center text-sm text-slate-500">Loading {meta.label}...</div>
          ) : items.length === 0 ? (
            <div className="p-10 text-center space-y-2">
              <FileText className="w-8 h-8 text-slate-300 mx-auto" />
              <p className="text-sm font-semibold text-slate-700">No {meta.label} records yet</p>
              <p className="text-xs text-slate-500">
                Create a draft record and route it through Review and Approval before publishing.
              </p>
            </div>
          ) : (
            <div className="overflow-x-auto">
              <table className="w-full text-left text-xs">
                <thead className="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase">
                  <tr>
                    <th className="px-4 py-3">Title / Name</th>
                    <th className="px-4 py-3">Status</th>
                    <th className="px-4 py-3">Workflow Transition</th>
                    <th className="px-4 py-3 text-right">Archive</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {items.map((item) => (
                    <tr key={String(item.id)} className="hover:bg-slate-50">
                      <td className="px-4 py-3 font-medium text-slate-900">
                        <div>{String(item[meta.titleField] ?? "")}</div>
                        <div className="text-[11px] text-slate-500 line-clamp-1">
                          {String(item[meta.summaryField] || item.slug || "")}
                        </div>
                      </td>
                      <td className="px-4 py-3">
                        <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-semibold">
                          <CheckCircle2 className="w-3 h-3 text-[#265728]" />
                          {String(item[statusCol] ?? "")}
                        </span>
                      </td>
                      <td className="px-4 py-3">
                        <div className="flex flex-wrap gap-1.5">
                          {(activeResource === "impact-metrics"
                            ? ["PENDING", "VERIFIED", "UNVERIFIED"]
                            : ["DRAFT", "REVIEW", "APPROVED", "PUBLISHED"]
                          ).map((st) => (
                            <button
                              key={st}
                              type="button"
                              onClick={() => handleStatusChange(String(item.id), st)}
                              className={`px-2 py-1 rounded border text-[11px] font-medium ${
                                item[statusCol] === st
                                  ? "bg-[#265728] text-white border-[#265728]"
                                  : "bg-white text-slate-600 border-slate-200 hover:bg-slate-100"
                              }`}
                            >
                              {st}
                            </button>
                          ))}
                        </div>
                      </td>
                      <td className="px-4 py-3 text-right">
                        <button
                          type="button"
                          onClick={() => handleArchive(String(item.id))}
                          className="p-1.5 rounded text-slate-400 hover:text-rose-600"
                          title="Archive"
                        >
                          <Archive className="w-4 h-4" />
                        </button>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </div>

        {showModal && (
          <div className="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
            <form
              onSubmit={handleCreate}
              className="bg-white rounded-xl max-w-md w-full p-6 space-y-4 shadow-xl"
            >
              <h2 className="text-lg font-bold text-slate-900">Create Draft {meta.label}</h2>
              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1">
                  Title / Name *
                </label>
                <input
                  type="text"
                  required
                  value={title}
                  onChange={(e) => setTitle(e.target.value)}
                  className="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm"
                />
              </div>
              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1">
                  {activeResource === "impact-metrics" ? "Display Value *" : "Summary / Tagline *"}
                </label>
                <textarea
                  required
                  rows={3}
                  value={summary}
                  onChange={(e) => setSummary(e.target.value)}
                  className="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm"
                />
              </div>
              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1">
                  Category
                </label>
                <input
                  type="text"
                  value={category}
                  onChange={(e) => setCategory(e.target.value)}
                  className="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm"
                />
              </div>
              <div className="flex justify-end gap-2 pt-2">
                <button
                  type="button"
                  onClick={() => setShowModal(false)}
                  className="px-4 py-2 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700"
                >
                  Cancel
                </button>
                <button
                  type="submit"
                  className="px-4 py-2 rounded-lg bg-[#265728] text-white text-xs font-semibold"
                >
                  Save as Draft
                </button>
              </div>
            </form>
          </div>
        )}
      </main>
    </>
  );
}

