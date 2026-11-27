import { publicApi, API_BASE_URL } from "@/lib/api-client";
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
} from "@/types";

async function safeFetch<T>(fn: () => Promise<{ data?: T }>, fallback: T): Promise<T> {
  if (!API_BASE_URL) return fallback;
  try {
    const res = await fn();
    return res.data ?? fallback;
  } catch {
    return fallback;
  }
}

export async function getAllPrograms(): Promise<Program[]> {
  return safeFetch(() => publicApi.getPrograms(), []);
}

export interface OrganizationSettings {
  orgName?: string;
  rcNumber?: string;
  email?: string;
  phone?: string;
  address?: string;
  operatingHours?: string;
  applicationsEnabled?: boolean;
  emailAlerts?: boolean;
  maintenanceMode?: boolean;
  hero?: {
    title?: string;
    description?: string;
    backgroundImage?: string;
    backgroundOpacity?: number;
    enableAnimation?: boolean;
  };
  organization?: OrganizationSettings;
}

export async function getOrganizationSettings(): Promise<OrganizationSettings | null> {
  const data = await safeFetch<Record<string, unknown> | null>(() => publicApi.getSettings(), null);
  if (!data) return null;
  const org = (data.organization as OrganizationSettings | undefined) ?? (data as OrganizationSettings);
  return {
    ...org,
    hero: org.hero ?? (data.hero as OrganizationSettings["hero"]),
  };
}

export async function getFeaturedPrograms(): Promise<Program[]> {
  return safeFetch(() => publicApi.getPrograms("?featured=true"), []);
}

export async function getOpenOpportunities(): Promise<Opportunity[]> {
  return safeFetch(() => publicApi.getOpportunities("?status=OPEN"), []);
}

export async function getAllOpportunities(): Promise<Opportunity[]> {
  return safeFetch(() => publicApi.getOpportunities(), []);
}

export async function getVerifiedImpactMetrics(): Promise<ImpactMetric[]> {
  return safeFetch(() => publicApi.getImpactMetrics(), []);
}

export async function getPublicPartners(): Promise<Partner[]> {
  return safeFetch(() => publicApi.getPartners(), []);
}

export async function getLatestPosts(): Promise<Post[]> {
  return safeFetch(() => publicApi.getPosts(), []);
}

export async function getUpcomingEvents(): Promise<Event[]> {
  return safeFetch(() => publicApi.getEvents(), []);
}

export async function getProducts(): Promise<Product[]> {
  return safeFetch(() => publicApi.getProducts(), []);
}

export async function getLabs(): Promise<InnovationLab[]> {
  return safeFetch(() => publicApi.getLabs(), []);
}

export async function getSectors(): Promise<DevelopmentSector[]> {
  return safeFetch(() => publicApi.getSectors(), []);
}

export async function getPublications(): Promise<Publication[]> {
  return safeFetch(() => publicApi.getPublications(), []);
}

export async function getFeaturedImpactStories(): Promise<ImpactStory[]> {
  return safeFetch(() => publicApi.getImpactStories(), []);
}

export async function getTeamMembers(): Promise<TeamMember[]> {
  return safeFetch(() => publicApi.getTeam(), []);
}
