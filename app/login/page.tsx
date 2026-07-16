"use client";

import React, { useState } from "react";
import { useRouter } from "next/navigation";
import Link from "next/link";
import { useAuth } from "@/components/AuthContext";
import { LogIn, Key, Mail, ShieldAlert, Loader2, Wrench } from "lucide-react";

export default function LoginPage() {
  const router = useRouter();
  const { login, user } = useAuth();

  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState("");

  const handleLoginSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!email || !password) {
      setError("Please fill out all login fields");
      return;
    }

    setLoading(true);
    setError("");
    const res = await login(email, password);
    setLoading(false);

    if (res.success) {
      router.push("/dashboard");
    } else {
      setError(res.error || "Invalid credentials");
    }
  };

  // Quick Login Utility
  const handleQuickLogin = async (demoEmail: string, demoPass: string) => {
    setLoading(true);
    setError("");
    const res = await login(demoEmail, demoPass);
    setLoading(false);

    if (res.success) {
      router.push("/dashboard");
    } else {
      setError(res.error || "Demo login failed");
    }
  };

  // If already logged in, redirect
  React.useEffect(() => {
    if (user) {
      router.push("/dashboard");
    }
  }, [user, router]);

  return (
    <div className="max-w-md mx-auto my-16 px-4">
      <div className="bg-white border rounded-3xl p-8 shadow-md space-y-6">
        
        {/* Brand Header */}
        <div className="text-center space-y-2">
          <div className="h-12 w-12 rounded-full bg-green-50 flex items-center justify-center mx-auto text-green-600">
            <Wrench className="h-6 w-6" />
          </div>
          <h2 className="text-2xl font-extrabold tracking-tight text-gray-900" style={{ fontFamily: "Space Grotesk, sans-serif" }}>
            Sign In to SkillsConnect
          </h2>
          <p className="text-xs text-gray-400">
            Enter your details to manage bookings, reviews, or your portfolio.
          </p>
        </div>

        {error && (
          <div className="p-3 bg-red-50 border border-red-100 text-red-600 text-xs font-semibold rounded-xl flex items-center gap-2">
            <ShieldAlert className="h-4 w-4 shrink-0" />
            <span>{error}</span>
          </div>
        )}

        {/* Standard Form */}
        <form onSubmit={handleLoginSubmit} className="space-y-4">
          <div className="space-y-1.5">
            <label className="text-xs font-bold text-gray-400 uppercase tracking-wider">Email Address</label>
            <div className="relative">
              <Mail className="absolute left-3 top-2.5 h-4.5 w-4.5 text-gray-400" />
              <input
                type="email"
                placeholder="your.email@example.com"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                className="w-full text-sm pl-10 pr-3 py-2 border border-gray-200 rounded-xl outline-none focus:border-green-500 transition-colors"
                required
              />
            </div>
          </div>

          <div className="space-y-1.5">
            <label className="text-xs font-bold text-gray-400 uppercase tracking-wider">Password</label>
            <div className="relative">
              <Key className="absolute left-3 top-2.5 h-4.5 w-4.5 text-gray-400" />
              <input
                type="password"
                placeholder="••••••••"
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                className="w-full text-sm pl-10 pr-3 py-2 border border-gray-200 rounded-xl outline-none focus:border-green-500 transition-colors"
                required
              />
            </div>
          </div>

          <button
            type="submit"
            disabled={loading}
            className="w-full bg-green-600 hover:bg-green-700 disabled:opacity-50 text-white font-bold py-2.5 rounded-xl shadow-md transition-all flex items-center justify-center gap-2 mt-2"
          >
            {loading ? <Loader2 className="h-4 w-4 animate-spin" /> : <LogIn className="h-4 w-4" />}
            <span>{loading ? "Authenticating..." : "Sign In"}</span>
          </button>
        </form>

        <div className="relative flex py-2 items-center">
          <div className="flex-grow border-t border-gray-100"></div>
          <span className="flex-shrink mx-4 text-gray-400 text-[10px] font-bold uppercase tracking-wider">Demo Quick Access</span>
          <div className="flex-grow border-t border-gray-100"></div>
        </div>

        {/* Quick Demo shortcuts */}
        <div className="grid grid-cols-1 gap-2.5">
          <button
            type="button"
            onClick={() => handleQuickLogin("emmanuel@example.com", "password123")}
            className="flex items-center justify-between p-3 border border-gray-100 rounded-xl bg-gray-50/50 hover:bg-green-50 hover:border-green-200 transition-all text-left text-xs"
          >
            <div className="space-y-0.5">
              <p className="font-bold text-gray-800">Emmanuel Mensah (Artisan)</p>
              <p className="text-gray-400">Professional Plumber, 8 yrs experience</p>
            </div>
            <span className="text-[10px] font-bold text-green-700 bg-green-100/50 px-2 py-0.5 rounded">Artisan</span>
          </button>

          <button
            type="button"
            onClick={() => handleQuickLogin("ama@example.com", "password123")}
            className="flex items-center justify-between p-3 border border-gray-100 rounded-xl bg-gray-50/50 hover:bg-green-50 hover:border-green-200 transition-all text-left text-xs"
          >
            <div className="space-y-0.5">
              <p className="font-bold text-gray-800">Ama Koomson (Customer)</p>
              <p className="text-gray-400">Standard Customer account in Cape Coast</p>
            </div>
            <span className="text-[10px] font-bold text-blue-700 bg-blue-100/50 px-2 py-0.5 rounded">Customer</span>
          </button>

          <button
            type="button"
            onClick={() => handleQuickLogin("admin@skillsconnect.gov.gh", "adminpassword")}
            className="flex items-center justify-between p-3 border border-gray-100 rounded-xl bg-gray-50/50 hover:bg-green-50 hover:border-green-200 transition-all text-left text-xs"
          >
            <div className="space-y-0.5">
              <p className="font-bold text-gray-800">Kwame Nkrumah (Admin)</p>
              <p className="text-gray-400">System admin - approves, suspends accounts</p>
            </div>
            <span className="text-[10px] font-bold text-purple-700 bg-purple-100/50 px-2 py-0.5 rounded">Admin</span>
          </button>
        </div>

        <div className="text-center pt-2">
          <p className="text-xs text-gray-500">
            Don&apos;t have an account?{" "}
            <Link href="/register" className="font-bold text-green-600 hover:text-green-700">
              Register now
            </Link>
          </p>
        </div>

      </div>
    </div>
  );
}
