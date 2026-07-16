"use client";

import React, { useState, useEffect } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { Search, MapPin, CheckCircle, Shield, Award, Users, Star, ArrowRight, ArrowUpRight } from "lucide-react";
import { Category, User } from "@/lib/db-store";

export default function HomePage() {
  const router = useRouter();
  const [searchQuery, setSearchQuery] = useState("");
  const [selectedRegion, setSelectedRegion] = useState("");
  const [categories, setCategories] = useState<Category[]>([]);
  const [featuredArtisans, setFeaturedArtisans] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    async function loadHomeData() {
      try {
        // Fetch categories
        const catRes = await fetch("/api/data", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ action: "get_categories" }),
        });
        const catData = await catRes.json();
        if (catData.categories) {
          setCategories(catData.categories);
        }

        // Fetch top 3 artisans
        const artRes = await fetch("/api/data", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ action: "get_artisans", only_approved: true }),
        });
        const artData = await artRes.json();
        if (artData.artisans) {
          // Sort by rating or views and take top 3
          const sorted = [...artData.artisans]
            .sort((a, b) => b.rating - a.rating || b.profile_views - a.profile_views)
            .slice(0, 3);
          setFeaturedArtisans(sorted);
        }
      } catch (e) {
        console.error("Failed to load home page data", e);
      } finally {
        setLoading(false);
      }
    }

    loadHomeData();
  }, []);

  const handleSearch = (e: React.FormEvent) => {
    e.preventDefault();
    let query = "/browse?";
    if (searchQuery) query += `search=${encodeURIComponent(searchQuery)}&`;
    if (selectedRegion) query += `region=${encodeURIComponent(selectedRegion)}`;
    router.push(query);
  };

  const ghanaRegions = [
    "Greater Accra",
    "Ashanti",
    "Eastern",
    "Western",
    "Central",
    "Volta",
    "Northern",
    "Bono",
    "Upper East",
    "Upper West",
  ];

  return (
    <div className="space-y-16 pb-16">
      {/* 1. HERO SECTION */}
      <section className="relative bg-gradient-to-br from-green-900 to-emerald-950 text-white overflow-hidden py-20 lg:py-28 px-4 sm:px-6 lg:px-8">
        <div className="absolute inset-0 opacity-10 bg-[radial-gradient(#fff_1px,transparent_1px)] [background-size:16px_16px]"></div>
        <div className="max-w-7xl mx-auto relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
          
          {/* Hero Left Content */}
          <div className="lg:col-span-7 space-y-6 text-left">
            <div className="inline-flex items-center gap-2 bg-emerald-800/50 border border-emerald-700/60 rounded-full px-3.5 py-1.5 text-xs font-semibold tracking-wide text-emerald-300">
              <Shield className="h-3.5 w-3.5" />
              100% Verified Ghana National Artisan Directory
            </div>
            
            <h1 className="text-4xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight leading-none" style={{ fontFamily: "Space Grotesk, sans-serif" }}>
              Find Trusted, Skilled <span className="text-green-400">Artisans</span> Near You
            </h1>
            
            <p className="text-lg sm:text-xl text-emerald-100 max-w-2xl leading-relaxed font-light">
              Connect directly with verified local plumbers, electricians, carpenters, masons, hairdressers, and fashion designers in Accra, Kumasi, and across Ghana.
            </p>

            {/* Hero Interactive Search Form */}
            <form onSubmit={handleSearch} className="bg-white p-2 rounded-xl shadow-xl flex flex-col md:flex-row gap-2 max-w-3xl text-gray-800">
              <div className="flex-1 flex items-center gap-2 px-3 border-b md:border-b-0 md:border-r border-gray-100 py-2">
                <Search className="h-5 w-5 text-gray-400 shrink-0" />
                <input
                  type="text"
                  placeholder="What service do you need? (e.g. plumber, wiring...)"
                  value={searchQuery}
                  onChange={(e) => setSearchQuery(e.target.value)}
                  className="w-full text-sm bg-transparent outline-none border-none placeholder-gray-400 focus:ring-0"
                />
              </div>

              <div className="flex items-center gap-2 px-3 py-2 shrink-0">
                <MapPin className="h-5 w-5 text-green-600 shrink-0" />
                <select
                  value={selectedRegion}
                  onChange={(e) => setSelectedRegion(e.target.value)}
                  className="bg-transparent text-sm font-medium outline-none border-none focus:ring-0 text-gray-700"
                >
                  <option value="">All Regions</option>
                  {ghanaRegions.map((r) => (
                    <option key={r} value={r}>
                      {r}
                    </option>
                  ))}
                </select>
              </div>

              <button
                type="submit"
                className="w-full md:w-auto bg-green-600 hover:bg-green-500 text-white text-sm font-medium px-6 py-3 rounded-lg shadow-md transition-all shrink-0 hover:scale-[1.02]"
              >
                Find Artisan
              </button>
            </form>

            <div className="flex flex-wrap gap-4 text-xs text-emerald-200 font-medium">
              <span className="flex items-center gap-1"><CheckCircle className="h-3.5 w-3.5 text-green-400" /> Vetted Backgrounds</span>
              <span className="flex items-center gap-1"><CheckCircle className="h-3.5 w-3.5 text-green-400" /> Zero Connection Fees</span>
              <span className="flex items-center gap-1"><CheckCircle className="h-3.5 w-3.5 text-green-400" /> Fast Response Rates</span>
            </div>
          </div>

          {/* Hero Right Statistics Card */}
          <div className="lg:col-span-5 flex justify-center lg:justify-end">
            <div className="bg-white/10 backdrop-blur-md rounded-2xl p-8 border border-white/15 w-full max-w-sm space-y-6">
              <h3 className="text-lg font-bold tracking-tight text-white border-b border-white/10 pb-3 flex justify-between items-center">
                <span>Featured Services</span>
                <span className="text-xs bg-green-500 text-white font-medium px-2 py-0.5 rounded-full">Ghana</span>
              </h3>
              
              <div className="space-y-4">
                <div className="flex justify-between items-center p-3 rounded-xl bg-white/5 hover:bg-white/10 transition-colors cursor-pointer" onClick={() => router.push("/browse?category=1")}>
                  <span className="text-sm font-medium">Plumbing & Pipe Fixing</span>
                  <ArrowUpRight className="h-4 w-4 text-green-400" />
                </div>
                <div className="flex justify-between items-center p-3 rounded-xl bg-white/5 hover:bg-white/10 transition-colors cursor-pointer" onClick={() => router.push("/browse?category=2")}>
                  <span className="text-sm font-medium">Electrical Wiring & Setup</span>
                  <ArrowUpRight className="h-4 w-4 text-green-400" />
                </div>
                <div className="flex justify-between items-center p-3 rounded-xl bg-white/5 hover:bg-white/10 transition-colors cursor-pointer" onClick={() => router.push("/browse?category=3")}>
                  <span className="text-sm font-medium">Carpentry & Cabinet Works</span>
                  <ArrowUpRight className="h-4 w-4 text-green-400" />
                </div>
              </div>

              <Link href="/browse" className="block text-center text-xs font-semibold text-green-400 hover:text-green-300 py-1 transition-colors">
                View All Available Categories &rarr;
              </Link>
            </div>
          </div>
        </div>
      </section>

      {/* 2. CATEGORIES GRID SECTION */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="text-center space-y-3 mb-10">
          <h2 className="text-3xl font-extrabold tracking-tight text-gray-900" style={{ fontFamily: "Space Grotesk, sans-serif" }}>
            Browse Artisans by Trade
          </h2>
          <p className="text-gray-500 max-w-xl mx-auto">
            Choose from Ghana&apos;s most in-demand vocational trades and connect with verified specialists.
          </p>
        </div>

        {loading ? (
          <div className="grid grid-cols-2 md:grid-cols-5 gap-4">
            {[...Array(10)].map((_, i) => (
              <div key={i} className="h-28 bg-gray-100 rounded-xl animate-pulse"></div>
            ))}
          </div>
        ) : (
          <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-4">
            {categories.map((cat) => (
              <Link
                key={cat.id}
                href={`/browse?category=${cat.id}`}
                className="group p-6 bg-white border border-gray-100 rounded-xl shadow-sm text-center flex flex-col items-center gap-3.5 transition-all hover:shadow-md hover:border-green-300 hover:scale-[1.03]"
              >
                <div className="h-12 w-12 rounded-full bg-green-50 flex items-center justify-center text-green-600 transition-colors group-hover:bg-green-600 group-hover:text-white">
                  <i className={`${cat.icon} text-lg`}></i>
                </div>
                <h3 className="text-sm font-semibold text-gray-800 tracking-tight group-hover:text-green-600">
                  {cat.name}
                </h3>
              </Link>
            ))}
          </div>
        )}
      </section>

      {/* 3. HOW IT WORKS SECTION */}
      <section className="bg-gray-100/60 border-y border-gray-100 py-16 px-4 sm:px-6 lg:px-8" id="how-it-works">
        <div className="max-w-7xl mx-auto space-y-12">
          <div className="text-center space-y-3">
            <h2 className="text-3xl font-extrabold tracking-tight text-gray-900" style={{ fontFamily: "Space Grotesk, sans-serif" }}>
              How SkillsConnect Works
            </h2>
            <p className="text-gray-500 max-w-xl mx-auto">
              Three simple, transparent steps to get professional handiwork done safely.
            </p>
          </div>

          <div className="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div className="bg-white p-8 rounded-2xl border border-gray-100 shadow-sm space-y-4">
              <div className="h-12 w-12 rounded-xl bg-green-100 text-green-700 flex items-center justify-center font-bold text-lg">
                1
              </div>
              <h3 className="text-lg font-bold text-gray-900">Browse & Filter</h3>
              <p className="text-sm text-gray-500 leading-relaxed">
                Search our directory by category, region, and district. Filter by experience or rating to find your perfect artisan.
              </p>
            </div>

            <div className="bg-white p-8 rounded-2xl border border-gray-100 shadow-sm space-y-4">
              <div className="h-12 w-12 rounded-xl bg-green-100 text-green-700 flex items-center justify-center font-bold text-lg">
                2
              </div>
              <h3 className="text-lg font-bold text-gray-900">Send Enquiry</h3>
              <p className="text-sm text-gray-500 leading-relaxed">
                Click &ldquo;Contact&rdquo;, write details about your job requirements, and submit. The artisan is instantly notified of your request.
              </p>
            </div>

            <div className="bg-white p-8 rounded-2xl border border-gray-100 shadow-sm space-y-4">
              <div className="h-12 w-12 rounded-xl bg-green-100 text-green-700 flex items-center justify-center font-bold text-lg">
                3
              </div>
              <h3 className="text-lg font-bold text-gray-900">Agree & Review</h3>
              <p className="text-sm text-gray-500 leading-relaxed">
                Receive replies, align on fees directly with the artisan, execute the job, and leave an honest rating to help others.
              </p>
            </div>
          </div>
        </div>
      </section>

      {/* 4. VETTED ARTISANS CAROUSEL/GRID SECTION */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="flex flex-col md:flex-row justify-between items-start md:items-end gap-4 mb-10">
          <div>
            <h2 className="text-3xl font-extrabold tracking-tight text-gray-900" style={{ fontFamily: "Space Grotesk, sans-serif" }}>
              Top Vetted Artisans This Month
            </h2>
            <p className="text-gray-500 mt-2">
              Highly rated specialists with verified portfolios and consistent positive feedback.
            </p>
          </div>
          <Link
            href="/browse"
            className="flex items-center gap-1.5 text-sm font-semibold text-green-600 hover:text-green-700 border-b border-green-200 pb-0.5"
          >
            Browse All Artisans <ArrowRight className="h-4 w-4" />
          </Link>
        </div>

        {loading ? (
          <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
            {[...Array(3)].map((_, i) => (
              <div key={i} className="h-96 bg-gray-100 rounded-2xl animate-pulse"></div>
            ))}
          </div>
        ) : (
          <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
            {featuredArtisans.map((artisan) => (
              <div
                key={artisan.id}
                className="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden flex flex-col justify-between hover:shadow-md transition-all"
              >
                <div className="p-6 space-y-4">
                  {/* Photo & Category */}
                  <div className="flex items-start gap-4">
                    <img
                      src={artisan.profile_photo || `https://picsum.photos/seed/placeholder-${artisan.id}/150/150`}
                      alt={artisan.full_name}
                      className="h-16 w-16 rounded-full object-cover border border-gray-100"
                    />
                    <div className="space-y-1">
                      <span className="inline-flex items-center gap-1 text-xs font-semibold text-green-700 bg-green-50 px-2 py-0.5 rounded-full">
                        <i className={artisan.category_icon}></i>
                        {artisan.category_name}
                      </span>
                      <h3 className="text-lg font-bold text-gray-900 tracking-tight">
                        {artisan.full_name}
                      </h3>
                      <div className="flex items-center gap-1 text-xs font-medium text-gray-500">
                        <MapPin className="h-3.5 w-3.5 text-gray-400" />
                        <span>{artisan.district}, {artisan.region}</span>
                      </div>
                    </div>
                  </div>

                  {/* Rating & Bio */}
                  <div className="flex items-center gap-2 border-y border-gray-50 py-2.5 text-sm font-medium text-gray-700">
                    <div className="flex items-center text-amber-400">
                      <Star className="h-4 w-4 fill-current" />
                      <span className="ml-1 text-gray-900 font-bold">{artisan.rating || "New"}</span>
                    </div>
                    <span className="text-gray-300">|</span>
                    <span className="text-gray-500 text-xs">{artisan.reviews_count} reviews</span>
                    <span className="text-gray-300">|</span>
                    <span className="text-gray-500 text-xs font-bold text-emerald-600">{artisan.years_of_experience}+ yrs exp</span>
                  </div>

                  <p className="text-sm text-gray-500 line-clamp-3 leading-relaxed">
                    {artisan.bio || "No professional biography has been provided yet."}
                  </p>
                </div>

                <div className="p-6 bg-gray-50 border-t border-gray-100 flex items-center justify-between">
                  <span className="text-xs text-gray-400 font-medium">
                    {artisan.profile_views || 0} profile views
                  </span>
                  <Link
                    href={`/artisan/${artisan.id}`}
                    className="inline-flex items-center gap-1 text-sm font-semibold text-green-600 hover:text-green-700"
                  >
                    View Profile &rarr;
                  </Link>
                </div>
              </div>
            ))}
          </div>
        )}
      </section>

      {/* 5. CALL TO ACTION FOR ARTISANS */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="bg-gradient-to-r from-green-600 to-emerald-700 rounded-3xl p-8 md:p-12 text-white shadow-lg relative overflow-hidden flex flex-col md:flex-row justify-between items-center gap-8">
          <div className="absolute inset-0 opacity-10 bg-[radial-gradient(#fff_1px,transparent_1px)] [background-size:20px_20px]"></div>
          
          <div className="relative z-10 max-w-2xl text-left space-y-4">
            <h2 className="text-2xl md:text-3xl font-extrabold tracking-tight" style={{ fontFamily: "Space Grotesk, sans-serif" }}>
              Are you a skilled Artisan in Ghana?
            </h2>
            <p className="text-emerald-50 text-sm md:text-base leading-relaxed">
              Join SkillsConnect today to gain national visibility, build an online reputation with customer reviews, showcase your portfolio gallery, and get connected directly with high-paying local clients.
            </p>
          </div>

          <div className="relative z-10 shrink-0">
            <Link
              href="/register?role=artisan"
              className="bg-white text-green-700 hover:bg-emerald-50 font-bold px-8 py-4 rounded-xl shadow-md transition-all flex items-center gap-2 hover:scale-105"
            >
              Sign Up as Artisan
              <ArrowRight className="h-5 w-5" />
            </Link>
          </div>
        </div>
      </section>
    </div>
  );
}
