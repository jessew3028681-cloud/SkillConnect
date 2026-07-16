"use client";

import React, { useState, useEffect } from "react";
import Link from "next/link";
import { useSearchParams, useRouter } from "next/navigation";
import { Search, MapPin, Star, Sparkles, Filter, SlidersHorizontal, BookOpen, Clock, Loader2 } from "lucide-react";
import { Category, User } from "@/lib/db-store";

export default function BrowsePage() {
  return (
    <React.Suspense fallback={
      <div className="flex flex-col items-center justify-center min-h-[60vh] gap-4">
        <Loader2 className="h-10 w-10 text-green-600 animate-spin" />
        <p className="text-sm font-medium text-gray-500">Syncing directory index...</p>
      </div>
    }>
      <BrowseContent />
    </React.Suspense>
  );
}

function BrowseContent() {
  const searchParams = useSearchParams();
  const router = useRouter();

  // Search/Filter States
  const [search, setSearch] = useState(searchParams.get("search") || "");
  const [category, setCategory] = useState(searchParams.get("category") || "");
  const [region, setRegion] = useState(searchParams.get("region") || "");
  const [experience, setExperience] = useState(searchParams.get("experience") || "");

  const [categories, setCategories] = useState<Category[]>([]);
  const [artisans, setArtisans] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);

  // Sync with searchParams on load/change
  useEffect(() => {
    setTimeout(() => {
      setSearch(searchParams.get("search") || "");
      setCategory(searchParams.get("category") || "");
      setRegion(searchParams.get("region") || "");
      setExperience(searchParams.get("experience") || "");
    }, 0);
  }, [searchParams]);

  useEffect(() => {
    async function loadBrowseData() {
      setLoading(true);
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

        // Fetch artisans
        const artRes = await fetch("/api/data", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({
            action: "get_artisans",
            category_id: category ? Number(category) : undefined,
            region: region || undefined,
            experience: experience ? Number(experience) : undefined,
            search: search || undefined,
            only_approved: true,
          }),
        });
        const artData = await artRes.json();
        if (artData.artisans) {
          setArtisans(artData.artisans);
        }
      } catch (e) {
        console.error("Failed to load browse page data", e);
      } finally {
        setLoading(false);
      }
    }

    loadBrowseData();
  }, [searchParams, category, region, experience, search]);

  const applyFilters = (e?: React.FormEvent) => {
    if (e) e.preventDefault();
    const params = new URLSearchParams();
    if (search) params.set("search", search);
    if (category) params.set("category", category);
    if (region) params.set("region", region);
    if (experience) params.set("experience", experience);
    router.push(`/browse?${params.toString()}`);
  };

  const clearFilters = () => {
    setSearch("");
    setCategory("");
    setRegion("");
    setExperience("");
    router.push("/browse");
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
    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
      {/* Search Header */}
      <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-gray-100 pb-6">
        <div>
          <h1 className="text-3xl font-extrabold text-gray-900 tracking-tight" style={{ fontFamily: "Space Grotesk, sans-serif" }}>
            Vetted Skilled Artisans
          </h1>
          <p className="text-sm text-gray-500 mt-1">
            Showing {artisans.length} verified artisans in Ghana matching your selection.
          </p>
        </div>

        {/* Link to AI Project Assistant banner */}
        <Link
          href="/ai-assistant"
          className="flex items-center gap-2 bg-gradient-to-r from-purple-600 to-indigo-600 text-white px-4 py-2.5 rounded-xl shadow-md font-medium text-sm transition-all hover:opacity-90 hover:scale-[1.01]"
        >
          <Sparkles className="h-4.5 w-4.5 text-yellow-300" />
          <span>Ask AI to Estimate or Plan Project</span>
        </Link>
      </div>

      {/* Filter Grid */}
      <div className="grid grid-cols-1 lg:grid-cols-4 gap-8">
        
        {/* Sidebar Filters */}
        <div className="lg:col-span-1 bg-white rounded-2xl border border-gray-150 p-6 shadow-sm space-y-6 h-fit sticky top-20">
          <div className="flex items-center justify-between border-b border-gray-50 pb-4">
            <h3 className="font-bold text-gray-900 flex items-center gap-2">
              <Filter className="h-4 w-4 text-green-600" />
              <span>Filters</span>
            </h3>
            <button
              onClick={clearFilters}
              className="text-xs font-semibold text-gray-400 hover:text-green-600 transition-colors"
            >
              Reset All
            </button>
          </div>

          <form onSubmit={applyFilters} className="space-y-4">
            {/* Search Input */}
            <div className="space-y-1.5">
              <label className="text-xs font-bold text-gray-400 uppercase tracking-wider">Search Keyword</label>
              <div className="relative">
                <Search className="absolute left-3 top-2.5 h-4 w-4 text-gray-400" />
                <input
                  type="text"
                  placeholder="Name, bio, skills..."
                  value={search}
                  onChange={(e) => setSearch(e.target.value)}
                  className="w-full text-sm pl-9 pr-3 py-2 border border-gray-200 rounded-lg outline-none focus:border-green-500 transition-colors"
                />
              </div>
            </div>

            {/* Category Dropdown */}
            <div className="space-y-1.5">
              <label className="text-xs font-bold text-gray-400 uppercase tracking-wider">Trade Category</label>
              <select
                value={category}
                onChange={(e) => setCategory(e.target.value)}
                className="w-full text-sm p-2 border border-gray-200 rounded-lg outline-none bg-white text-gray-700 focus:border-green-500"
              >
                <option value="">All Categories</option>
                {categories.map((cat) => (
                  <option key={cat.id} value={cat.id}>
                    {cat.name}
                  </option>
                ))}
              </select>
            </div>

            {/* Region Dropdown */}
            <div className="space-y-1.5">
              <label className="text-xs font-bold text-gray-400 uppercase tracking-wider">Ghana Region</label>
              <select
                value={region}
                onChange={(e) => setRegion(e.target.value)}
                className="w-full text-sm p-2 border border-gray-200 rounded-lg outline-none bg-white text-gray-700 focus:border-green-500"
              >
                <option value="">All Regions</option>
                {ghanaRegions.map((r) => (
                  <option key={r} value={r}>
                    {r}
                  </option>
                ))}
              </select>
            </div>

            {/* Experience Selection */}
            <div className="space-y-1.5">
              <label className="text-xs font-bold text-gray-400 uppercase tracking-wider">Min. Experience (Years)</label>
              <select
                value={experience}
                onChange={(e) => setExperience(e.target.value)}
                className="w-full text-sm p-2 border border-gray-200 rounded-lg outline-none bg-white text-gray-700 focus:border-green-500"
              >
                <option value="">Any Experience</option>
                <option value="1">1+ Years</option>
                <option value="3">3+ Years</option>
                <option value="5">5+ Years</option>
                <option value="8">8+ Years</option>
                <option value="10">10+ Years</option>
              </select>
            </div>

            <button
              type="submit"
              className="w-full bg-green-600 hover:bg-green-700 text-white py-2 rounded-lg text-sm font-semibold shadow-sm transition-colors mt-2"
            >
              Apply Filter
            </button>
          </form>
        </div>

        {/* Artisans List Grid */}
        <div className="lg:col-span-3">
          {loading ? (
            <div className="flex flex-col items-center justify-center py-24 gap-4">
              <Loader2 className="h-10 w-10 text-green-600 animate-spin" />
              <p className="text-sm text-gray-500 font-medium">Fetching vetted artisans in Ghana...</p>
            </div>
          ) : artisans.length === 0 ? (
            <div className="bg-white border rounded-2xl p-12 text-center space-y-4">
              <div className="h-16 w-16 bg-gray-50 text-gray-400 rounded-full flex items-center justify-center mx-auto text-xl">
                🔎
              </div>
              <h3 className="text-lg font-bold text-gray-900">No Artisans Found</h3>
              <p className="text-sm text-gray-500 max-w-sm mx-auto leading-relaxed">
                We couldn&apos;t find any approved artisans matching your criteria. Try loosening your filters or search keywords.
              </p>
              <button
                onClick={clearFilters}
                className="bg-green-100 hover:bg-green-200 text-green-700 font-bold text-sm px-6 py-2.5 rounded-lg transition-colors"
              >
                Reset Search
              </button>
            </div>
          ) : (
            <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
              {artisans.map((artisan) => (
                <div
                  key={artisan.id}
                  className="bg-white rounded-2xl border border-gray-150 p-6 shadow-sm hover:shadow-md hover:border-green-100 transition-all flex flex-col justify-between gap-5"
                >
                  <div className="space-y-4">
                    {/* Header: Photo & Category Tag */}
                    <div className="flex items-start justify-between gap-2">
                      <div className="flex gap-3">
                        <img
                          src={artisan.profile_photo || `https://picsum.photos/seed/artisan-${artisan.id}/150/150`}
                          alt={artisan.full_name}
                          className="h-14 w-14 rounded-full object-cover border border-gray-100 shrink-0"
                        />
                        <div className="space-y-0.5">
                          <h3 className="text-base font-bold text-gray-900 tracking-tight leading-tight hover:text-green-600 transition-colors">
                            <Link href={`/artisan/${artisan.id}`}>{artisan.full_name}</Link>
                          </h3>
                          <div className="flex items-center gap-1 text-xs text-gray-500">
                            <MapPin className="h-3.5 w-3.5 text-gray-400 shrink-0" />
                            <span className="truncate">{artisan.district}, {artisan.region}</span>
                          </div>
                        </div>
                      </div>

                      <span className="inline-flex items-center gap-1 text-[10px] font-bold text-green-700 bg-green-50 px-2 py-1 rounded-full uppercase tracking-wider shrink-0">
                        <i className={artisan.category_icon}></i>
                        {artisan.category_name}
                      </span>
                    </div>

                    {/* Stats */}
                    <div className="flex items-center gap-3 text-xs font-semibold text-gray-500 border-y border-gray-50 py-2.5">
                      <div className="flex items-center text-amber-400">
                        <Star className="h-4 w-4 fill-current" />
                        <span className="ml-1 text-gray-900 font-bold">{artisan.rating || "New"}</span>
                      </div>
                      <span className="text-gray-200">•</span>
                      <span>{artisan.reviews_count} Reviews</span>
                      <span className="text-gray-200">•</span>
                      <span className="text-emerald-700">{artisan.years_of_experience}+ Years Experience</span>
                    </div>

                    <p className="text-xs text-gray-500 line-clamp-3 leading-relaxed">
                      {artisan.bio || "This registered expert artisan hasn't filled out their professional summary yet."}
                    </p>
                  </div>

                  {/* Footer view profile */}
                  <div className="flex items-center justify-between border-t border-gray-50 pt-4">
                    <span className="text-[10px] text-gray-400 font-medium">
                      {artisan.profile_views || 0} Profile Views
                    </span>
                    <Link
                      href={`/artisan/${artisan.id}`}
                      className="bg-green-50 hover:bg-green-600 hover:text-white text-green-700 px-4 py-2 rounded-lg text-xs font-semibold shadow-sm transition-all flex items-center gap-1"
                    >
                      <span>View Profile &rarr;</span>
                    </Link>
                  </div>
                </div>
              ))}
            </div>
          )}
        </div>

      </div>
    </div>
  );
}
