import React from "react";
import Link from "next/link";
import { Metadata } from "next";
import { PublicLayout } from "@/components/layout/PublicLayout";
import { PageHeader } from "@/components/layout/PageHeader";
import {
  GraduationCap,
  Rocket,
  Landmark,
  BarChart3,
  Network,
  Users,
  ArrowRight,
} from "lucide-react";

export const metadata: Metadata = {
  title: "What We Do | Core Practice Areas",
  description:
    "Explore Startup Jigawa's six core practice areas: Digital Skills and Learning, Entrepreneurship, Civic Technology, Research and Evidence, Ecosystem Development, and Community Inclusion.",
};

const practiceAreas = [
  {
    title: "Digital Skills and Learning",
    icon: GraduationCap,
    summary:
      "Structured training pathways from foundational digital literacy to software engineering, data analysis, and workplace readiness.",
    details: [
      "Digital Skills Academy cohorts in Dutse and across Jigawa LGAs",
      "Co-delivery of national initiatives including 3MTT and NJFP",
      "Practical, project-based curriculum aligned with real work",
    ],
    href: "/programs",
    cta: "Explore Programmes",
  },
  {
    title: "Entrepreneurship and Startup Development",
    icon: Rocket,
    summary:
      "Supporting early-stage founders, MSMEs, and local innovators with product validation, technical mentorship, and market readiness.",
    details: [
      "Problem-discovery and prototype incubation support",
      "Digital adoption advisory for local businesses",
      "Homegrown solutions built for low-bandwidth environments",
    ],
    href: "/innovation",
    cta: "Explore Innovation Labs",
  },
  {
    title: "Civic Technology and Innovation",
    icon: Landmark,
    summary:
      "Building practical digital tools and open-government workflows that strengthen transparency, citizen feedback, and public service delivery.",
    details: [
      "Collaboration with Open Government Partnership (OGP) Jigawa",
      "Citizen feedback and budget-tracking mechanisms",
      "Community-to-Policy pathway connecting field evidence to institutions",
    ],
    href: "/sectors/govtech",
    cta: "View GovTech Sector",
  },
  {
    title: "Research, Data, and Evidence",
    icon: BarChart3,
    summary:
      "Field surveys, baseline studies, and Monitoring, Evaluation, and Learning (MEL) practices that ground decisions in verified data.",
    details: [
      "Community baseline assessments across Jigawa's 27 LGAs",
      "Strict verification protocols before publishing impact figures",
      "Policy briefs and open-access knowledge products",
    ],
    href: "/research",
    cta: "Browse Research",
  },
  {
    title: "Ecosystem Development",
    icon: Network,
    summary:
      "Connecting young talent, government MDAs, development partners, academic institutions, and civil society into a cohesive network.",
    details: [
      "Institutional partnerships with state, federal, and international bodies",
      "Hackathons, innovation sprints, and stakeholder convenings",
      "Shared physical hub infrastructure in Dutse",
    ],
    href: "/partners",
    cta: "View Partners",
  },
  {
    title: "Inclusion and Community Development",
    icon: Users,
    summary:
      "Expanding equitable access to technology for women, girls, rural communities, and underserved youth across Jigawa State.",
    details: [
      "Dedicated Women & Girls in Tech initiatives",
      "Outreach beyond urban centres to rural LGAs",
      "Accessible, low-bandwidth-first programme design",
    ],
    href: "/opportunities",
    cta: "See Open Opportunities",
  },
];

export default function WhatWeDoPage() {
  return (
    <PublicLayout>
      <PageHeader
        title="What We Do"
        description="Startup Jigawa connects talent, technology, research, civic participation, and institutions through six integrated areas of work."
        breadcrumbs={[{ label: "What We Do" }]}
      />

      <section className="py-16 sm:py-20 bg-white">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            {practiceAreas.map((area) => {
              const Icon = area.icon;
              return (
                <article
                  key={area.title}
                  className="flex flex-col justify-between p-7 rounded-2xl border border-slate-200 bg-white hover:border-[#265728]/40 hover:shadow-md transition-all"
                >
                  <div>
                    <div className="w-12 h-12 rounded-xl bg-[#eaf4eb] text-[#265728] flex items-center justify-center mb-5">
                      <Icon className="w-6 h-6" aria-hidden="true" />
                    </div>
                    <h2 className="text-xl font-bold text-slate-900">
                      {area.title}
                    </h2>
                    <p className="mt-3 text-sm text-slate-600 leading-relaxed">
                      {area.summary}
                    </p>
                    <ul className="mt-5 space-y-2 text-xs text-slate-700">
                      {area.details.map((item) => (
                        <li key={item} className="flex items-start gap-2">
                          <span className="mt-1.5 w-1.5 h-1.5 rounded-full bg-[#265728] shrink-0" />
                          <span>{item}</span>
                        </li>
                      ))}
                    </ul>
                  </div>

                  <div className="mt-7 pt-5 border-t border-slate-100">
                    <Link
                      href={area.href}
                      className="inline-flex items-center gap-2 text-sm font-semibold text-[#265728] hover:text-[#1b411d]"
                    >
                      <span>{area.cta}</span>
                      <ArrowRight className="w-4 h-4" aria-hidden="true" />
                    </Link>
                  </div>
                </article>
              );
            })}
          </div>
        </div>
      </section>
    </PublicLayout>
  );
}

