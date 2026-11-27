import type { MetadataRoute } from "next";

const SITE_URL = (process.env.NEXT_PUBLIC_SITE_URL || "https://www.startupjigawa.com").replace(/\/+$/, "");

export default function sitemap(): MetadataRoute.Sitemap {
  const staticRoutes = [
    "",
    "/about",
    "/what-we-do",
    "/programs",
    "/opportunities",
    "/innovation",
    "/sectors",
    "/sectors/agtech",
    "/sectors/healthtech",
    "/sectors/edutech",
    "/sectors/govtech",
    "/sectors/commerce",
    "/impact",
    "/research",
    "/news-events",
    "/partners",
    "/contact",
    "/privacy",
    "/terms",
  ];

  const now = new Date();
  return staticRoutes.map((route) => ({
    url: `${SITE_URL}${route}`,
    lastModified: now,
    changeFrequency: route === "" || route === "/opportunities" || route === "/news-events" ? "weekly" : "monthly",
    priority: route === "" ? 1.0 : 0.8,
  }));
}

