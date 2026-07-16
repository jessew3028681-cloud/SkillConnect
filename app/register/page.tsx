"use client";

import React, { useState, useEffect } from "react";
import { useRouter, useSearchParams } from "next/navigation";
import Link from "next/link";
import { useAuth } from "@/components/AuthContext";
import { UserPlus, Mail, Key, User as UserIcon, Phone, MapPin, Briefcase, FileText, Loader2, Wrench } from "lucide-react";
import { Category } from "@/lib/db-store";

export default function RegisterPage() {
  return (
    <React.Suspense fallback={
      <div className="flex flex-col items-center justify-center min-h-[60vh] gap-4">
        <Loader2 className="h-10 w-10 text-green-600 animate-spin" />
        <p className="text-sm font-medium text-gray-500">Preparing Registration Form...</p>
      </div>
    }>
      <RegisterContent />
    </React.Suspense>
  );
}

function RegisterContent() {
  const router = useRouter();
  const searchParams = useSearchParams();
  const { register, user } = useAuth();

  // Role toggle
  const [role, setRole] = useState<"customer" | "artisan">((searchParams.get("role") as "customer" | "artisan") || "customer");

  // Input states
  const [fullName, setFullName] = useState("");
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [phone, setPhone] = useState("");
  const [region, setRegion] = useState("");
  const [district, setDistrict] = useState("");

  // Artisan-only fields
  const [tradeCategoryId, setTradeCategoryId] = useState("");
  const [yearsOfExperience, setYearsOfExperience] = useState("");
  const [bio, setBio] = useState("");

  const [categories, setCategories] = useState<Category[]>([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState("");

  useEffect(() => {
    async function loadCategories() {
      try {
        const res = await fetch("/api/data", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ action: "get_categories" }),
        });
        const data = await res.json();
        if (data.categories) {
          setCategories(data.categories);
        }
      } catch (e) {
        console.error(e);
      }
    }
    loadCategories();
  }, []);

  const handleRegisterSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError("");

    if (!fullName || !email || !password || !phone || !region || !district) {
      setError("Please fill out all standard fields");
      return;
    }

    if (role === "artisan" && (!tradeCategoryId || !yearsOfExperience)) {
      setError("Please select your trade category and specify your experience");
      return;
    }

    setLoading(true);

    const payload: any = {
      role,
      full_name: fullName,
      email,
      password,
      phone,
      region,
      district,
    };

    if (role === "artisan") {
      payload.trade_category_id = Number(tradeCategoryId);
      payload.years_of_experience = Number(yearsOfExperience);
      payload.bio = bio;
    }

    const res = await register(payload);
    setLoading(false);

    if (res.success) {
      router.push("/dashboard");
    } else {
      setError(res.error || "Registration failed");
    }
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

  // Redirect if logged in
  useEffect(() => {
    if (user) {
      router.push("/dashboard");
    }
  }, [user, router]);

  return (
    <div className="max-w-xl mx-auto my-12 px-4">
      <div className="bg-white border rounded-3xl p-8 shadow-md space-y-6">
        
        {/* Header */}
        <div className="text-center space-y-2">
          <div className="h-12 w-12 rounded-full bg-green-50 flex items-center justify-center mx-auto text-green-600">
            <Wrench className="h-6 w-6" />
          </div>
          <h2 className="text-2xl font-extrabold tracking-tight text-gray-900" style={{ fontFamily: "Space Grotesk, sans-serif" }}>
            Join SkillsConnect Ghana
          </h2>
          <p className="text-xs text-gray-400">
            Sign up to connect with vetted local artisans or grow your service brand online.
          </p>
        </div>

        {/* Toggle Switch */}
        <div className="bg-gray-100 p-1.5 rounded-xl grid grid-cols-2 text-center text-sm font-semibold text-gray-700">
          <button
            type="button"
            onClick={() => setRole("customer")}
            className={`py-2 rounded-lg transition-all ${
              role === "customer"
                ? "bg-white text-green-700 shadow-sm font-bold"
                : "hover:text-gray-900"
            }`}
          >
            I am a Customer
          </button>
          <button
            type="button"
            onClick={() => setRole("artisan")}
            className={`py-2 rounded-lg transition-all ${
              role === "artisan"
                ? "bg-white text-green-700 shadow-sm font-bold"
                : "hover:text-gray-900"
            }`}
          >
            I am an Artisan
          </button>
        </div>

        {error && (
          <div className="p-3 bg-red-50 border border-red-100 text-red-600 text-xs font-semibold rounded-xl leading-relaxed">
            ⚠️ {error}
          </div>
        )}

        {/* Register Form */}
        <form onSubmit={handleRegisterSubmit} className="space-y-4">
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            
            {/* Full Name */}
            <div className="space-y-1.5">
              <label className="text-xs font-bold text-gray-400 uppercase tracking-wider">Full Name</label>
              <div className="relative">
                <UserIcon className="absolute left-3 top-2.5 h-4.5 w-4.5 text-gray-400" />
                <input
                  type="text"
                  placeholder="e.g. Kwame Mensah"
                  value={fullName}
                  onChange={(e) => setFullName(e.target.value)}
                  className="w-full text-sm pl-10 pr-3 py-2 border border-gray-200 rounded-xl outline-none focus:border-green-500"
                  required
                />
              </div>
            </div>

            {/* Email */}
            <div className="space-y-1.5">
              <label className="text-xs font-bold text-gray-400 uppercase tracking-wider">Email Address</label>
              <div className="relative">
                <Mail className="absolute left-3 top-2.5 h-4.5 w-4.5 text-gray-400" />
                <input
                  type="email"
                  placeholder="name@example.com"
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                  className="w-full text-sm pl-10 pr-3 py-2 border border-gray-200 rounded-xl outline-none focus:border-green-500"
                  required
                />
              </div>
            </div>

          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            
            {/* Phone Number */}
            <div className="space-y-1.5">
              <label className="text-xs font-bold text-gray-400 uppercase tracking-wider">Phone Number</label>
              <div className="relative">
                <Phone className="absolute left-3 top-2.5 h-4.5 w-4.5 text-gray-400" />
                <input
                  type="text"
                  placeholder="e.g. +233 24 123 4567"
                  value={phone}
                  onChange={(e) => setPhone(e.target.value)}
                  className="w-full text-sm pl-10 pr-3 py-2 border border-gray-200 rounded-xl outline-none focus:border-green-500"
                  required
                />
              </div>
            </div>

            {/* Password */}
            <div className="space-y-1.5">
              <label className="text-xs font-bold text-gray-400 uppercase tracking-wider">Password</label>
              <div className="relative">
                <Key className="absolute left-3 top-2.5 h-4.5 w-4.5 text-gray-400" />
                <input
                  type="password"
                  placeholder="••••••••"
                  value={password}
                  onChange={(e) => setPassword(e.target.value)}
                  className="w-full text-sm pl-10 pr-3 py-2 border border-gray-200 rounded-xl outline-none focus:border-green-500"
                  required
                />
              </div>
            </div>

          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            
            {/* Region */}
            <div className="space-y-1.5">
              <label className="text-xs font-bold text-gray-400 uppercase tracking-wider">Region</label>
              <div className="relative">
                <MapPin className="absolute left-3 top-2.5 h-4.5 w-4.5 text-gray-400" />
                <select
                  value={region}
                  onChange={(e) => setRegion(e.target.value)}
                  className="w-full text-sm pl-10 pr-3 py-2 border border-gray-200 rounded-xl bg-white outline-none text-gray-700 focus:border-green-500"
                  required
                >
                  <option value="">Select Region</option>
                  {ghanaRegions.map((r) => (
                    <option key={r} value={r}>
                      {r}
                    </option>
                  ))}
                </select>
              </div>
            </div>

            {/* District */}
            <div className="space-y-1.5">
              <label className="text-xs font-bold text-gray-400 uppercase tracking-wider">District / City</label>
              <div className="relative">
                <MapPin className="absolute left-3 top-2.5 h-4.5 w-4.5 text-gray-400" />
                <input
                  type="text"
                  placeholder="e.g. Accra Metropolitan"
                  value={district}
                  onChange={(e) => setDistrict(e.target.value)}
                  className="w-full text-sm pl-10 pr-3 py-2 border border-gray-200 rounded-xl outline-none focus:border-green-500"
                  required
                />
              </div>
            </div>

          </div>

          {/* Artisan-Only dynamic fields */}
          {role === "artisan" && (
            <div className="space-y-4 pt-4 border-t border-gray-100 bg-green-50/20 p-4 rounded-2xl border border-green-100/50">
              <h3 className="font-bold text-sm text-green-800 flex items-center gap-1.5">
                <Briefcase className="h-4 w-4" />
                <span>Artisan Qualifications & Profile details</span>
              </h3>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                {/* Trade Category selection */}
                <div className="space-y-1.5">
                  <label className="text-xs font-bold text-green-700 uppercase tracking-wider">Trade Category</label>
                  <select
                    value={tradeCategoryId}
                    onChange={(e) => setTradeCategoryId(e.target.value)}
                    className="w-full text-sm p-2 border border-gray-250 bg-white rounded-xl outline-none text-gray-700 focus:border-green-500"
                    required
                  >
                    <option value="">Select Category</option>
                    {categories.map((cat) => (
                      <option key={cat.id} value={cat.id}>
                        {cat.name}
                      </option>
                    ))}
                  </select>
                </div>

                {/* Years of Experience */}
                <div className="space-y-1.5">
                  <label className="text-xs font-bold text-green-700 uppercase tracking-wider">Years of Experience</label>
                  <input
                    type="number"
                    placeholder="e.g. 5"
                    min="0"
                    value={yearsOfExperience}
                    onChange={(e) => setYearsOfExperience(e.target.value)}
                    className="w-full text-sm p-2 border border-gray-250 bg-white rounded-xl outline-none text-gray-700 focus:border-green-500"
                    required
                  />
                </div>
              </div>

              {/* Biography summary */}
              <div className="space-y-1.5">
                <label className="text-xs font-bold text-green-700 uppercase tracking-wider flex items-center gap-1">
                  <FileText className="h-3.5 w-3.5" />
                  <span>Professional Biography / Pitch</span>
                </label>
                <textarea
                  placeholder="Tell clients about your background, special skills, locations you serve, and your work philosophy..."
                  value={bio}
                  onChange={(e) => setBio(e.target.value)}
                  rows={4}
                  className="w-full text-sm p-3 border border-gray-250 bg-white rounded-xl outline-none focus:border-green-500 text-gray-700"
                ></textarea>
              </div>

              <div className="p-3 bg-blue-50 border border-blue-100 text-[11px] text-blue-700 rounded-xl leading-relaxed font-semibold">
                ℹ️ Note: Artisan accounts are created in &ldquo;Pending approval&rdquo; status. You will be able to log in, but you will only appear in public directory listings once an admin approves your profile.
              </div>
            </div>
          )}

          <button
            type="submit"
            disabled={loading}
            className="w-full bg-green-600 hover:bg-green-700 disabled:opacity-50 text-white font-bold py-3 rounded-xl shadow-md transition-all flex items-center justify-center gap-2 mt-4"
          >
            {loading ? <Loader2 className="h-5 w-5 animate-spin" /> : <UserPlus className="h-5 w-5" />}
            <span>{loading ? "Registering account..." : "Complete Registration"}</span>
          </button>
        </form>

        <div className="text-center pt-2">
          <p className="text-xs text-gray-500">
            Already have an account?{" "}
            <Link href="/login" className="font-bold text-green-600 hover:text-green-700">
              Sign In
            </Link>
          </p>
        </div>

      </div>
    </div>
  );
}
