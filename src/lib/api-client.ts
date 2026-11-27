import {
  Program,
  Opportunity,
  ImpactMetric,
  Partner,
  Post,
  Event,
  Product,
  ImpactStory,
  TeamMember,
  Publication,
  InnovationLab,
  DevelopmentSector,
  ContactSubmission,
} from "@/types";

const RAW_BASE = process.env.NEXT_PUBLIC_API_BASE_URL || "";
export const API_BASE_URL = RAW_BASE.replace(/\/+$/, "");

let inMemoryAccessToken: string | null = null;

export function setAccessToken(token: string | null): void {
  inMemoryAccessToken = token;
}

export function getAccessToken(): string | null {
  return inMemoryAccessToken;
}

export interface ApiResponse<T> {
  success: boolean;
  message: string;
  data?: T;
  meta?: {
    page?: number;
    perPage?: number;
    total?: number;
  };
  errors?: Record<string, string>;
}

export class ApiError extends Error {
  status: number;
  errors?: Record<string, string>;

  constructor(message: string, status: number, errors?: Record<string, string>) {
    super(message);
    this.status = status;
    this.errors = errors;
  }
}

export interface AdminUser {
  id: string;
  email: string;
  name: string;
  role: string;
  permissions: string[];
}

export async function apiFetch<T>(
  path: string,
  options: RequestInit & { skipAuthRefresh?: boolean } = {}
): Promise<ApiResponse<T>> {
  if (!API_BASE_URL) {
    throw new ApiError("NEXT_PUBLIC_API_BASE_URL is not configured.", 503);
  }

  const { skipAuthRefresh, headers: customHeaders, ...rest } = options;
  const isFormData = typeof FormData !== "undefined" && rest.body instanceof FormData;

  const headers: Record<string, string> = {
    ...(isFormData ? {} : { "Content-Type": "application/json" }),
    ...(customHeaders as Record<string, string> | undefined),
  };

  if (inMemoryAccessToken && !headers["Authorization"]) {
    headers["Authorization"] = `Bearer ${inMemoryAccessToken}`;
  }

  const res = await fetch(`${API_BASE_URL}${path}`, {
    ...rest,
    headers,
    credentials: "include",
    cache: rest.cache ?? "no-store",
  });

  if (res.status === 401 && !skipAuthRefresh && path !== "/auth/login" && path !== "/auth/refresh") {
    const refreshed = await tryRefreshSession();
    if (refreshed) {
      headers["Authorization"] = `Bearer ${inMemoryAccessToken}`;
      const retry = await fetch(`${API_BASE_URL}${path}`, {
        ...rest,
        headers,
        credentials: "include",
        cache: "no-store",
      });
      const retryJson = (await retry.json().catch(() => ({}))) as ApiResponse<T>;
      if (!retry.ok || !retryJson.success) {
        throw new ApiError(retryJson.message || "Request failed.", retry.status, retryJson.errors);
      }
      return retryJson;
    }
  }

  const json = (await res.json().catch(() => ({}))) as ApiResponse<T>;
  if (!res.ok || !json.success) {
    throw new ApiError(json.message || "Request failed.", res.status, json.errors);
  }
  return json;
}

async function tryRefreshSession(): Promise<boolean> {
  if (!API_BASE_URL) return false;
  try {
    const res = await fetch(`${API_BASE_URL}/auth/refresh`, {
      method: "POST",
      credentials: "include",
      cache: "no-store",
    });
    if (!res.ok) {
      inMemoryAccessToken = null;
      return false;
    }
    const json = (await res.json()) as ApiResponse<{ accessToken: string; user: AdminUser }>;
    if (json.success && json.data?.accessToken) {
      inMemoryAccessToken = json.data.accessToken;
      return true;
    }
    inMemoryAccessToken = null;
    return false;
  } catch {
    inMemoryAccessToken = null;
    return false;
  }
}

export const publicApi = {
  getSettings: () => apiFetch<Record<string, unknown>>("/settings"),
  getPrograms: (query = "") => apiFetch<Program[]>(`/programs${query}`),
  getProgramBySlug: (slug: string) => apiFetch<Program>(`/programs/${encodeURIComponent(slug)}`),
  getOpportunities: (query = "") => apiFetch<Opportunity[]>(`/opportunities${query}`),
  getLabs: () => apiFetch<InnovationLab[]>("/labs"),
  getProducts: () => apiFetch<Product[]>("/products"),
  getSectors: () => apiFetch<DevelopmentSector[]>("/sectors"),
  getSectorBySlug: (slug: string) => apiFetch<DevelopmentSector>(`/sectors/${encodeURIComponent(slug)}`),
  getImpactMetrics: () => apiFetch<ImpactMetric[]>("/impact/metrics"),
  getImpactStories: () => apiFetch<ImpactStory[]>("/impact/stories"),
  getPartners: () => apiFetch<Partner[]>("/partners"),
  getPublications: (query = "") => apiFetch<Publication[]>(`/publications${query}`),
  getPosts: (query = "") => apiFetch<Post[]>(`/posts${query}`),
  getEvents: () => apiFetch<Event[]>("/events"),
  getTeam: () => apiFetch<TeamMember[]>("/team"),
  submitContact: (payload: ContactSubmission & { consentGiven?: boolean }) =>
    apiFetch<{ id: string; stored: boolean; emailNotificationSent: boolean }>("/contact", {
      method: "POST",
      body: JSON.stringify(payload),
    }),
  subscribeNewsletter: (email: string) =>
    apiFetch<{ email: string; status: string }>("/newsletter", {
      method: "POST",
      body: JSON.stringify({ email }),
    }),
};

export const adminApi = {
  login: async (email: string, password: string, rememberMe = false) => {
    const res = await apiFetch<{ accessToken: string; expiresIn: number; user: AdminUser }>("/auth/login", {
      method: "POST",
      body: JSON.stringify({ email, password, rememberMe }),
      skipAuthRefresh: true,
    });
    if (res.data?.accessToken) {
      setAccessToken(res.data.accessToken);
    }
    return res;
  },
  logout: async () => {
    try {
      await apiFetch("/auth/logout", { method: "POST", skipAuthRefresh: true });
    } finally {
      setAccessToken(null);
    }
  },
  restoreSession: async (): Promise<AdminUser | null> => {
    if (!getAccessToken()) {
      const ok = await tryRefreshSession();
      if (!ok) return null;
    }
    try {
      const me = await apiFetch<{ user: AdminUser }>("/auth/me");
      return me.data?.user ?? null;
    } catch {
      return null;
    }
  },
  dashboard: () => apiFetch<Record<string, number>>("/admin/dashboard"),
  list: <T = Record<string, unknown>>(resource: string, query = "") =>
    apiFetch<T[]>(`/admin/${resource}${query}`),
  create: <T = Record<string, unknown>>(resource: string, payload: Record<string, unknown>) =>
    apiFetch<T>(`/admin/${resource}`, { method: "POST", body: JSON.stringify(payload) }),
  update: <T = Record<string, unknown>>(resource: string, id: string, payload: Record<string, unknown>) =>
    apiFetch<T>(`/admin/${resource}/${encodeURIComponent(id)}`, { method: "PUT", body: JSON.stringify(payload) }),
  archive: (resource: string, id: string) =>
    apiFetch(`/admin/${resource}/${encodeURIComponent(id)}`, { method: "DELETE" }),
  listInquiries: (query = "") => apiFetch<Record<string, unknown>[]>(`/admin/inquiries${query}`),
  updateInquiry: (id: string, status: string, notes?: string) =>
    apiFetch(`/admin/inquiries/${encodeURIComponent(id)}`, {
      method: "PATCH",
      body: JSON.stringify({ status, notes }),
    }),
  getSettings: () => apiFetch<Record<string, unknown>>("/admin/settings"),
  updateSettings: (key: string, value: Record<string, unknown>) =>
    apiFetch("/admin/settings", { method: "PUT", body: JSON.stringify({ key, value }) }),
  uploadMedia: (file: File, folder = "general", altText?: string) => {
    const formData = new FormData();
    formData.append("file", file);
    formData.append("folder", folder);
    if (altText) formData.append("altText", altText);
    return apiFetch<{ id: string; url: string; fileName: string; sizeBytes: number }>("/admin/media", {
      method: "POST",
      body: formData,
    });
  },
  listMedia: () => apiFetch<Record<string, unknown>[]>("/admin/media"),
  deleteMedia: (id: string) => apiFetch(`/admin/media/${encodeURIComponent(id)}`, { method: "DELETE" }),
  listUsers: () => apiFetch<Record<string, unknown>[]>("/admin/users"),
  createUser: (payload: Record<string, unknown>) =>
    apiFetch("/admin/users", { method: "POST", body: JSON.stringify(payload) }),
  auditLogs: (query = "") => apiFetch<Record<string, unknown>[]>(`/admin/audit-logs${query}`),
};

