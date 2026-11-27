import React from "react";
import Link from "next/link";
import { Metadata } from "next";
import { PublicLayout } from "@/components/layout/PublicLayout";
import { PageHeader } from "@/components/layout/PageHeader";
import { EmptyState } from "@/components/ui/EmptyState";
import { getPublications } from "@/lib/data";
import { FileText, Download } from "lucide-react";

export const dynamic = "force-dynamic";
export const revalidate = 0;

export const metadata: Metadata = {
  title: "Research, Policy & Knowledge Products",
  description:
    "Access publications, policy briefs, baseline studies, and civic data dashboards produced by Startup Jigawa's Research & Civic Data Lab.",
};

export default async function ResearchPage({
  searchParams,
}: {
  searchParams: Promise<{ category?: string }>;
}) {
  const { category } = await searchParams;
  const activeCategory = category || "All Publications";
  const allPublications = await getPublications();

  const categories = [
    "All Publications",
    "Policy Briefs",
    "Baseline Surveys",
    "Civic Tech Case Studies",
    "Annual Impact Audits",
  ];

  const publications =
    activeCategory === "All Publications"
      ? allPublications
      : allPublications.filter(
          (p) => p.category.toLowerCase() === activeCategory.toLowerCase()
        );

  return (
    <PublicLayout>
      <PageHeader
        badge="Research"
        title="Research &amp; Publications"
        description="Field studies, policy briefs, and community survey reports produced by Startup Jigawa across the 27 Local Government Areas of Jigawa State."
        breadcrumbs={[{ label: "Research" }]}
      />

      <section className="py-12 sm:py-16 bg-white">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="flex items-center gap-2 overflow-x-auto pb-4 mb-8 border-b border-slate-200">
            {categories.map((cat) => {
              const isActive = activeCategory === cat;
              const href =
                cat === "All Publications"
                  ? "/research"
                  : `/research?category=${encodeURIComponent(cat)}`;
              return (
                <Link
                  key={cat}
                  href={href}
                  className={`px-4 py-2 rounded-lg text-xs font-semibold whitespace-nowrap transition-colors ${
                    isActive
                      ? "bg-[#265728] text-white"
                      : "bg-slate-100 text-slate-700 hover:bg-slate-200"
                  }`}
                >
                  {cat}
                </Link>
              );
            })}
          </div>

          {publications.length > 0 ? (
            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
              {publications.map((pub) => (
                <article
                  key={pub.id}
                  className="p-6 rounded-2xl border border-slate-200 bg-white flex flex-col justify-between"
                >
                  <div>
                    <div className="flex items-center justify-between gap-2 text-xs text-[#265728] font-semibold mb-2">
                      <span>{pub.category}</span>
                      {pub.publishedDate && (
                        <span className="text-slate-400 font-normal">
                          {pub.publishedDate}
                        </span>
                      )}
                    </div>
                    <h2 className="text-lg font-bold text-slate-900">
                      {pub.title}
                    </h2>
                    <p className="mt-2 text-sm text-slate-600 leading-relaxed">
                      {pub.summary}
                    </p>
                  </div>
                  <div className="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between text-xs">
                    <span className="text-slate-500 flex items-center gap-1.5">
                      <FileText className="w-3.5 h-3.5" aria-hidden="true" />
                      {pub.authors?.join(", ") || "Startup Jigawa Research"}
                    </span>
                    {pub.fileUrl && (
                      <a
                        href={pub.fileUrl}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="inline-flex items-center gap-1 font-semibold text-[#265728] hover:underline"
                      >
                        <Download className="w-3.5 h-3.5" aria-hidden="true" />
                        <span>Download</span>
                      </a>
                    )}
                  </div>
                </article>
              ))}
            </div>
          ) : (
            <EmptyState
              title="No Publications Available Right Now"
              description="Our research team is compiling our latest policy briefs and community survey reports. They will be published here once approved."
              actionLabel="View Our Impact"
              actionHref="/impact"
            />
          )}

          <div className="mt-16 p-8 rounded-2xl bg-slate-50 border border-slate-200 flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
            <div className="max-w-2xl">
              <h3 className="text-base font-bold text-slate-900">
                Commission Research or Request Datasets
              </h3>
              <p className="mt-1 text-sm text-slate-600">
                Development partners, academic institutions, and government MDAs can collaborate with our Research &amp; Civic Data Lab for baseline assessments and field evaluations across Jigawa State.
              </p>
            </div>
            <Link
              href="/contact"
              className="px-5 py-2.5 rounded-lg bg-[#265728] hover:bg-[#1b411d] text-white text-sm font-semibold whitespace-nowrap transition-colors"
            >
              Contact Research Lab
            </Link>
          </div>
        </div>
      </section>
    </PublicLayout>
  );
}
