"use client";

import React, { useState, useEffect } from "react";
import { useRouter } from "next/navigation";
import Link from "next/link";
import { useAuth } from "@/components/AuthContext";
import {
  LayoutDashboard,
  Mail,
  Heart,
  Settings,
  FolderHeart,
  Image as ImageIcon,
  CheckCircle,
  XCircle,
  UserCheck,
  AlertTriangle,
  Send,
  Loader2,
  Phone,
  Clock,
  Trash2,
  Plus,
  Star
} from "lucide-react";
import { User, Enquiry, GalleryPhoto, Category } from "@/lib/db-store";

export default function DashboardPage() {
  const router = useRouter();
  const { user, loading: authLoading, updateUser, logout } = useAuth();

  const [activeTab, setActiveTab] = useState("overview");

  // Shared Data States
  const [categories, setCategories] = useState<Category[]>([]);
  const [enquiries, setEnquiries] = useState<any[]>([]);
  const [savedArtisans, setSavedArtisans] = useState<any[]>([]);
  const [gallery, setGallery] = useState<GalleryPhoto[]>([]);
  
  // Admin-only Data States
  const [adminStats, setAdminStats] = useState<any>(null);
  const [adminArtisans, setAdminArtisans] = useState<any[]>([]);
  const [adminCustomers, setAdminCustomers] = useState<any[]>([]);

  // Page Load State
  const [loading, setLoading] = useState(true);

  // Form edit states
  const [fullName, setFullName] = useState("");
  const [email, setEmail] = useState("");
  const [phone, setPhone] = useState("");
  const [region, setRegion] = useState("");
  const [district, setDistrict] = useState("");
  const [bio, setBio] = useState("");
  const [tradeCategoryId, setTradeCategoryId] = useState("");
  const [yearsOfExperience, setYearsOfExperience] = useState("");

  const [updateSuccess, setUpdateSuccess] = useState(false);
  const [updateError, setUpdateError] = useState("");

  // Portfolio states
  const [newPhotoUrl, setNewPhotoUrl] = useState("");
  const [addingPhoto, setAddingPhoto] = useState(false);

  // Enquiry reply state
  const [replyTextMap, setReplyTextMap] = useState<{ [id: number]: string }>({});
  const [submittingReplyMap, setSubmittingReplyMap] = useState<{ [id: number]: boolean }>({});

  useEffect(() => {
    if (authLoading) return;
    const currentUser = user;
    if (!currentUser) {
      router.push("/login");
      return;
    }

    // Sync form values on user load
    setTimeout(() => {
      setFullName(currentUser.full_name);
      setEmail(currentUser.email);
      setPhone(currentUser.phone);
      setRegion(currentUser.region);
      setDistrict(currentUser.district);
      if (currentUser.role === "artisan") {
        setBio(currentUser.bio || "");
        setTradeCategoryId(String(currentUser.trade_category_id || ""));
        setYearsOfExperience(String(currentUser.years_of_experience || "0"));
      }
    }, 0);

    async function loadDashboardData() {
      const activeUser = user;
      if (!activeUser) return;
      try {
        setLoading(true);

        // Fetch categories
        const catRes = await fetch("/api/data", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ action: "get_categories" }),
        });
        const catData = await catRes.json();
        if (catData.categories) setCategories(catData.categories);

        // Fetch user-specific data
        if (activeUser.role === "customer") {
          // Get customer enquiries
          const enqRes = await fetch("/api/data", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ action: "get_enquiries", user_id: activeUser.id, role: "customer" }),
          });
          const enqData = await enqRes.json();
          if (enqData.enquiries) setEnquiries(enqData.enquiries);

          // Get bookmarked artisans
          const bRes = await fetch("/api/data", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ action: "get_saved_artisans", customer_id: activeUser.id }),
          });
          const bData = await bRes.json();
          if (bData.saved_artisans) setSavedArtisans(bData.saved_artisans);

        } else if (activeUser.role === "artisan") {
          // Get artisan enquiries
          const enqRes = await fetch("/api/data", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ action: "get_enquiries", user_id: activeUser.id, role: "artisan" }),
          });
          const enqData = await enqRes.json();
          if (enqData.enquiries) setEnquiries(enqData.enquiries);

          // Get artisan details & gallery photos
          const detailRes = await fetch("/api/data", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ action: "get_artisan_detail", id: activeUser.id }),
          });
          const detailData = await detailRes.json();
          if (detailData.gallery) setGallery(detailData.gallery);

        } else if (activeUser.role === "admin") {
          // Get admin system control stats
          const adRes = await fetch("/api/data", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ action: "admin_get_stats" }),
          });
          const adData = await adRes.json();
          if (adData.stats) setAdminStats(adData.stats);
          if (adData.artisans) setAdminArtisans(adData.artisans);
          if (adData.customers) setAdminCustomers(adData.customers);
        }

      } catch (e) {
        console.error("Failed to load dashboard statistics", e);
      } finally {
        setLoading(false);
      }
    }

    loadDashboardData();
  }, [user, authLoading, router]);

  if (authLoading || loading) {
    return (
      <div className="flex flex-col items-center justify-center min-h-[60vh] gap-4">
        <Loader2 className="h-10 w-10 text-green-600 animate-spin" />
        <p className="text-sm font-medium text-gray-500">Syncing with secure server state...</p>
      </div>
    );
  }

  if (!user) return null;

  // PROFILE SETTINGS FORM SUBMITTER
  const handleUpdateProfile = async (e: React.FormEvent) => {
    e.preventDefault();
    setUpdateSuccess(false);
    setUpdateError("");

    try {
      const res = await fetch("/api/data", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          action: "update_profile",
          user_id: user.id,
          full_name: fullName,
          email,
          phone,
          region,
          district,
          bio: user.role === "artisan" ? bio : undefined,
          trade_category_id: user.role === "artisan" ? Number(tradeCategoryId) : undefined,
          years_of_experience: user.role === "artisan" ? Number(yearsOfExperience) : undefined,
        }),
      });

      const data = await res.json();
      if (res.ok) {
        setUpdateSuccess(true);
        updateUser(data.user);
      } else {
        setUpdateError(data.error || "Profile update failed");
      }
    } catch (err: any) {
      setUpdateError(err.message || "An error occurred");
    }
  };

  // ARTISAN REPLY TO ENQUIRY SUBMITTER
  const handleReplyEnquiry = async (enquiryId: number) => {
    const replyText = replyTextMap[enquiryId];
    if (!replyText || !replyText.trim()) return;

    setSubmittingReplyMap((prev) => ({ ...prev, [enquiryId]: true }));
    try {
      const res = await fetch("/api/data", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          action: "reply_enquiry",
          enquiry_id: enquiryId,
          reply: replyText,
        }),
      });

      if (res.ok) {
        // Clear reply box
        setReplyTextMap((prev) => ({ ...prev, [enquiryId]: "" }));
        
        // Reload enquiries inbox
        const enqRes = await fetch("/api/data", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ action: "get_enquiries", user_id: user.id, role: "artisan" }),
        });
        const enqData = await enqRes.json();
        if (enqData.enquiries) setEnquiries(enqData.enquiries);
      }
    } catch (e) {
      console.error(e);
    } finally {
      setSubmittingReplyMap((prev) => ({ ...prev, [enquiryId]: false }));
    }
  };

  // PORTFOLIO PHOTO UPLOADER
  const handleAddPhoto = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!newPhotoUrl.trim()) return;

    setAddingPhoto(true);
    try {
      const res = await fetch("/api/data", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          action: "add_gallery_photo",
          artisan_id: user.id,
          photo_url: newPhotoUrl,
        }),
      });

      if (res.ok) {
        setNewPhotoUrl("");
        // Reload gallery photos
        const detailRes = await fetch("/api/data", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ action: "get_artisan_detail", id: user.id }),
        });
        const detailData = await detailRes.json();
        if (detailData.gallery) setGallery(detailData.gallery);
      }
    } catch (e) {
      console.error(e);
    } finally {
      setAddingPhoto(false);
    }
  };

  // PORTFOLIO PHOTO DELETER
  const handleDeletePhoto = async (photoId: number) => {
    if (!confirm("Are you sure you want to delete this photo from your portfolio gallery?")) return;

    try {
      const res = await fetch("/api/data", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          action: "delete_gallery_photo",
          photo_id: photoId,
        }),
      });

      if (res.ok) {
        setGallery((prev) => prev.filter((p) => p.id !== photoId));
      }
    } catch (e) {
      console.error(e);
    }
  };

  // ADMIN ACTION: APPROVE/REJECT ARTISAN
  const handleAdminApprove = async (artisanId: number, approve: boolean) => {
    try {
      const res = await fetch("/api/data", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          action: "admin_approve_artisan",
          artisan_id: artisanId,
          approve,
        }),
      });

      if (res.ok) {
        // Reload admin list
        const adRes = await fetch("/api/data", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ action: "admin_get_stats" }),
        });
        const adData = await adRes.json();
        if (adData.stats) setAdminStats(adData.stats);
        if (adData.artisans) setAdminArtisans(adData.artisans);
      }
    } catch (e) {
      console.error(e);
    }
  };

  // ADMIN ACTION: SUSPEND/UNSUSPEND USER
  const handleAdminToggleSuspend = async (userId: number) => {
    try {
      const res = await fetch("/api/data", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          action: "admin_toggle_suspend",
          user_id: userId,
        }),
      });

      if (res.ok) {
        // Reload admin list
        const adRes = await fetch("/api/data", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ action: "admin_get_stats" }),
        });
        const adData = await adRes.json();
        if (adData.stats) setAdminStats(adData.stats);
        if (adData.artisans) setAdminArtisans(adData.artisans);
        if (adData.customers) setAdminCustomers(adData.customers);
      }
    } catch (e) {
      console.error(e);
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

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        
        {/* SIDE BAR NAVIGATION */}
        <div className="lg:col-span-3 bg-white border border-gray-150 rounded-2xl p-5 shadow-sm space-y-6">
          
          {/* Mini profile snippet */}
          <div className="text-center space-y-2 border-b pb-5">
            <div className="h-16 w-16 bg-green-100 text-green-700 rounded-2xl mx-auto flex items-center justify-center font-bold text-xl uppercase shadow-inner">
              {user.full_name[0]}
            </div>
            <div className="space-y-0.5">
              <h3 className="font-extrabold text-gray-900 leading-tight">{user.full_name}</h3>
              <p className="text-xs text-gray-400 truncate">{user.email}</p>
            </div>
            <span className="inline-block text-[10px] font-bold text-green-800 bg-green-100/50 px-2.5 py-0.5 rounded-full capitalize border border-green-200">
              {user.role} Dashboard
            </span>
          </div>

          <div className="flex flex-col gap-1.5 text-sm font-semibold text-gray-600">
            <button
              onClick={() => setActiveTab("overview")}
              className={`flex items-center gap-2 px-3 py-2.5 rounded-xl transition-all ${
                activeTab === "overview"
                  ? "bg-green-600 text-white shadow-sm"
                  : "hover:bg-gray-50 hover:text-green-600"
              }`}
            >
              <LayoutDashboard className="h-4 w-4" />
              <span>Overview</span>
            </button>

            {user.role === "customer" && (
              <>
                <button
                  onClick={() => setActiveTab("enquiries")}
                  className={`flex items-center justify-between px-3 py-2.5 rounded-xl transition-all ${
                    activeTab === "enquiries"
                      ? "bg-green-600 text-white shadow-sm"
                      : "hover:bg-gray-50 hover:text-green-600"
                  }`}
                >
                  <span className="flex items-center gap-2">
                    <Mail className="h-4 w-4" />
                    <span>My Bookings</span>
                  </span>
                  <span className="text-xs bg-gray-100 text-gray-500 font-bold px-2 py-0.5 rounded-full group-hover:bg-white">
                    {enquiries.length}
                  </span>
                </button>

                <button
                  onClick={() => setActiveTab("saved")}
                  className={`flex items-center justify-between px-3 py-2.5 rounded-xl transition-all ${
                    activeTab === "saved"
                      ? "bg-green-600 text-white shadow-sm"
                      : "hover:bg-gray-50 hover:text-green-600"
                  }`}
                >
                  <span className="flex items-center gap-2">
                    <Heart className="h-4 w-4" />
                    <span>Saved Artisans</span>
                  </span>
                  <span className="text-xs bg-gray-100 text-gray-500 font-bold px-2 py-0.5 rounded-full">
                    {savedArtisans.length}
                  </span>
                </button>
              </>
            )}

            {user.role === "artisan" && (
              <>
                <button
                  onClick={() => setActiveTab("inbox")}
                  className={`flex items-center justify-between px-3 py-2.5 rounded-xl transition-all ${
                    activeTab === "inbox"
                      ? "bg-green-600 text-white shadow-sm"
                      : "hover:bg-gray-50 hover:text-green-600"
                  }`}
                >
                  <span className="flex items-center gap-2">
                    <Mail className="h-4 w-4" />
                    <span>Enquiries Received</span>
                  </span>
                  <span className="text-xs bg-gray-100 text-gray-500 font-bold px-2 py-0.5 rounded-full">
                    {enquiries.filter((e) => e.status === "Pending").length}
                  </span>
                </button>

                <button
                  onClick={() => setActiveTab("portfolio")}
                  className={`flex items-center gap-2 px-3 py-2.5 rounded-xl transition-all ${
                    activeTab === "portfolio"
                      ? "bg-green-600 text-white shadow-sm"
                      : "hover:bg-gray-50 hover:text-green-600"
                  }`}
                >
                  <ImageIcon className="h-4 w-4" />
                  <span>My Gallery Portfolio</span>
                </button>
              </>
            )}

            {user.role === "admin" && (
              <>
                <button
                  onClick={() => setActiveTab("approve-artisans")}
                  className={`flex items-center justify-between px-3 py-2.5 rounded-xl transition-all ${
                    activeTab === "approve-artisans"
                      ? "bg-green-600 text-white shadow-sm"
                      : "hover:bg-gray-50 hover:text-green-600"
                  }`}
                >
                  <span className="flex items-center gap-2">
                    <UserCheck className="h-4 w-4" />
                    <span>Verification Approver</span>
                  </span>
                  <span className="text-xs bg-amber-100 text-amber-700 font-bold px-2 py-0.5 rounded-full">
                    {adminStats?.pending_artisans || 0}
                  </span>
                </button>

                <button
                  onClick={() => setActiveTab("manage-users")}
                  className={`flex items-center gap-2 px-3 py-2.5 rounded-xl transition-all ${
                    activeTab === "manage-users"
                      ? "bg-green-600 text-white shadow-sm"
                      : "hover:bg-gray-50 hover:text-green-600"
                  }`}
                >
                  <AlertTriangle className="h-4 w-4" />
                  <span>Flagged & Users Control</span>
                </button>
              </>
            )}

            <button
              onClick={() => setActiveTab("settings")}
              className={`flex items-center gap-2 px-3 py-2.5 rounded-xl transition-all ${
                activeTab === "settings"
                  ? "bg-green-600 text-white shadow-sm"
                  : "hover:bg-gray-50 hover:text-green-600"
              }`}
            >
              <Settings className="h-4 w-4" />
              <span>Profile Settings</span>
            </button>
          </div>

        </div>

        {/* WORKSPACE CENTRAL CONTENT AREA */}
        <div className="lg:col-span-9 space-y-6">
          
          {/* 1. OVERVIEW TAB VIEW */}
          {activeTab === "overview" && (
            <div className="space-y-6">
              
              {/* Title & Greetings */}
              <div className="bg-white border rounded-2xl p-6 shadow-sm flex flex-col sm:flex-row justify-between items-center gap-4">
                <div className="text-center sm:text-left space-y-1">
                  <h2 className="text-2xl font-extrabold text-gray-900 tracking-tight" style={{ fontFamily: "Space Grotesk, sans-serif" }}>
                    Welcome back, {user.full_name}!
                  </h2>
                  <p className="text-sm text-gray-500">
                    Ghana standard time: {new Date().toLocaleDateString("en-GH", { weekday: "long", year: "numeric", month: "long", day: "numeric" })}
                  </p>
                </div>

                {/* Status indicator for Artisans */}
                {user.role === "artisan" && (
                  <div>
                    {user.is_approved === 1 ? (
                      <span className="inline-flex items-center gap-1 bg-green-50 border border-green-150 text-green-700 font-bold text-xs px-3.5 py-1.5 rounded-full">
                        <CheckCircle className="h-4 w-4" /> Public Directory Active
                      </span>
                    ) : user.is_approved === 0 ? (
                      <span className="inline-flex items-center gap-1 bg-amber-50 border border-amber-150 text-amber-700 font-bold text-xs px-3.5 py-1.5 rounded-full">
                        <Clock className="h-4 w-4" /> Pending Verification Review
                      </span>
                    ) : (
                      <span className="inline-flex items-center gap-1 bg-red-50 border border-red-150 text-red-700 font-bold text-xs px-3.5 py-1.5 rounded-full">
                        <XCircle className="h-4 w-4" /> Account Suspended
                      </span>
                    )}
                  </div>
                )}
              </div>

              {/* Stats Counters Grid */}
              {user.role === "customer" && (
                <div className="grid grid-cols-1 sm:grid-cols-3 gap-6">
                  <div className="bg-white border p-6 rounded-2xl shadow-sm text-center sm:text-left space-y-1">
                    <p className="text-xs text-gray-400 font-bold uppercase tracking-wider">Bookings Placed</p>
                    <p className="text-3xl font-extrabold text-gray-900">{enquiries.length}</p>
                  </div>
                  <div className="bg-white border p-6 rounded-2xl shadow-sm text-center sm:text-left space-y-1">
                    <p className="text-xs text-gray-400 font-bold uppercase tracking-wider">Saved Handymen</p>
                    <p className="text-3xl font-extrabold text-gray-900">{savedArtisans.length}</p>
                  </div>
                  <div className="bg-white border p-6 rounded-2xl shadow-sm text-center sm:text-left space-y-1">
                    <p className="text-xs text-gray-400 font-bold uppercase tracking-wider">Account Role</p>
                    <p className="text-xl font-extrabold text-green-700 capitalize">{user.role}</p>
                  </div>
                </div>
              )}

              {user.role === "artisan" && (
                <div className="grid grid-cols-1 sm:grid-cols-3 gap-6">
                  <div className="bg-white border p-6 rounded-2xl shadow-sm text-center sm:text-left space-y-1">
                    <p className="text-xs text-gray-400 font-bold uppercase tracking-wider">Total Profile Views</p>
                    <p className="text-3xl font-extrabold text-gray-900">{user.profile_views || 0}</p>
                  </div>
                  <div className="bg-white border p-6 rounded-2xl shadow-sm text-center sm:text-left space-y-1">
                    <p className="text-xs text-gray-400 font-bold uppercase tracking-wider font-bold">Enquiries Received</p>
                    <p className="text-3xl font-extrabold text-gray-900">{enquiries.length}</p>
                  </div>
                  <div className="bg-white border p-6 rounded-2xl shadow-sm text-center sm:text-left space-y-1">
                    <p className="text-xs text-gray-400 font-bold uppercase tracking-wider">Pending replies</p>
                    <p className="text-3xl font-extrabold text-amber-600">
                      {enquiries.filter((e) => e.status === "Pending").length}
                    </p>
                  </div>
                </div>
              )}

              {user.role === "admin" && adminStats && (
                <div className="grid grid-cols-1 sm:grid-cols-4 gap-6">
                  <div className="bg-white border p-5 rounded-xl shadow-sm space-y-1">
                    <p className="text-[10px] text-gray-400 font-bold uppercase tracking-wider">Total Directory Accounts</p>
                    <p className="text-2xl font-extrabold text-gray-900">{adminStats.total_users}</p>
                  </div>
                  <div className="bg-white border p-5 rounded-xl shadow-sm space-y-1">
                    <p className="text-[10px] text-gray-400 font-bold uppercase tracking-wider text-amber-700">Verification Queue</p>
                    <p className="text-2xl font-extrabold text-amber-600">{adminStats.pending_artisans}</p>
                  </div>
                  <div className="bg-white border p-5 rounded-xl shadow-sm space-y-1">
                    <p className="text-[10px] text-gray-400 font-bold uppercase tracking-wider">Approved Artisans</p>
                    <p className="text-2xl font-extrabold text-emerald-600">{adminStats.approved_artisans}</p>
                  </div>
                  <div className="bg-white border p-5 rounded-xl shadow-sm space-y-1">
                    <p className="text-[10px] text-gray-400 font-bold uppercase tracking-wider">Bookings Exchanged</p>
                    <p className="text-2xl font-extrabold text-gray-900">{adminStats.total_enquiries}</p>
                  </div>
                </div>
              )}

              {/* General Helpful Guidelines */}
              <div className="bg-white border rounded-2xl p-6 shadow-sm space-y-3">
                <h3 className="font-bold text-gray-900">Get Started with SkillsConnect</h3>
                <p className="text-sm text-gray-500 leading-relaxed">
                  Use the left sidebar navigation panel to manage your account and details. If you&apos;re looking for technical estimating help, troubleshooting repair ideas, or visual interior inspirations, check out our customized **AI Project Assistant** from the navbar!
                </p>
              </div>

            </div>
          )}

          {/* 2. CUSTOMER ENQUIRIES TAB */}
          {activeTab === "enquiries" && user.role === "customer" && (
            <div className="bg-white border rounded-2xl p-6 shadow-sm space-y-6">
              <h2 className="text-xl font-bold text-gray-900">My Bookings & Enquiries Sent</h2>
              
              {enquiries.length === 0 ? (
                <p className="text-sm text-gray-400 italic">You haven&apos;t sent any booking requests yet. Browse the directory to contact local experts.</p>
              ) : (
                <div className="space-y-4">
                  {enquiries.map((enq) => (
                    <div key={enq.id} className="border border-gray-150 rounded-xl p-5 space-y-4">
                      <div className="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 border-b border-gray-50 pb-3">
                        <div>
                          <h4 className="font-bold text-gray-800">To: {enq.artisan_name}</h4>
                          <p className="text-xs text-gray-400 capitalize font-medium">{enq.artisan_category}</p>
                        </div>
                        <div className="flex items-center gap-3 text-xs">
                          <span className="text-gray-400">{new Date(enq.date_sent).toLocaleDateString()}</span>
                          {enq.status === "Replied" ? (
                            <span className="bg-green-100 text-green-700 font-bold px-2.5 py-0.5 rounded-full text-[10px]">
                              Replied
                            </span>
                          ) : (
                            <span className="bg-amber-100 text-amber-700 font-bold px-2.5 py-0.5 rounded-full text-[10px]">
                              Pending Reply
                            </span>
                          )}
                        </div>
                      </div>

                      <div className="space-y-2">
                        <div className="bg-gray-50/50 border p-3 rounded-xl text-sm text-gray-600">
                          <p className="font-semibold text-xs text-gray-400 mb-1">My Message:</p>
                          <p className="whitespace-pre-line leading-relaxed">&ldquo;{enq.message}&rdquo;</p>
                        </div>

                        {enq.reply && (
                          <div className="bg-green-50/40 border border-green-100 p-3.5 rounded-xl text-sm text-gray-700">
                            <p className="font-bold text-xs text-green-800 mb-1">Artisan&apos;s Reply:</p>
                            <p className="whitespace-pre-line leading-relaxed">&ldquo;{enq.reply}&rdquo;</p>
                            
                            {/* Show phone number for direct coordinate */}
                            <div className="mt-3 pt-2.5 border-t border-green-100/50 flex items-center gap-1 text-xs text-green-800 font-semibold">
                              <Phone className="h-3.5 w-3.5" />
                              <span>Direct Phone: {enq.artisan_phone}</span>
                            </div>
                          </div>
                        )}
                      </div>
                    </div>
                  ))}
                </div>
              )}
            </div>
          )}

          {/* 3. CUSTOMER SAVED ARTISANS TAB */}
          {activeTab === "saved" && user.role === "customer" && (
            <div className="bg-white border rounded-2xl p-6 shadow-sm space-y-6">
              <h2 className="text-xl font-bold text-gray-900">My Bookmarked Artisans</h2>
              
              {savedArtisans.length === 0 ? (
                <p className="text-sm text-gray-400 italic">You don&apos;t have any saved artisans yet.</p>
              ) : (
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  {savedArtisans.map((artisan) => (
                    <div key={artisan.id} className="border border-gray-150 rounded-xl p-4 flex justify-between items-start hover:border-green-300 transition-all">
                      <div className="space-y-2">
                        <div className="flex gap-2.5 items-center">
                          <img
                            src={artisan.profile_photo || `https://picsum.photos/seed/artisan-${artisan.id}/150/150`}
                            alt={artisan.full_name}
                            className="h-10 w-10 rounded-full object-cover border"
                          />
                          <div>
                            <h4 className="font-bold text-sm text-gray-800 leading-tight">{artisan.full_name}</h4>
                            <p className="text-[10px] text-gray-400 font-semibold">{artisan.category_name}</p>
                          </div>
                        </div>
                        <div className="flex items-center gap-2 text-xs font-semibold text-gray-500">
                          <div className="flex items-center text-amber-400">
                            <Star className="h-3.5 w-3.5 fill-current" />
                            <span className="ml-1 text-gray-900 font-bold">{artisan.rating || "New"}</span>
                          </div>
                          <span>•</span>
                          <span>{artisan.years_of_experience} yrs exp</span>
                        </div>
                        <Link href={`/artisan/${artisan.id}`} className="inline-block text-xs font-semibold text-green-600 hover:text-green-700">
                          View profile &rarr;
                        </Link>
                      </div>
                    </div>
                  ))}
                </div>
              )}
            </div>
          )}

          {/* 4. ARTISAN INBOX (ENQUIRIES RECEIVED) */}
          {activeTab === "inbox" && user.role === "artisan" && (
            <div className="bg-white border rounded-2xl p-6 shadow-sm space-y-6">
              <h2 className="text-xl font-bold text-gray-900">Enquiries & Job Requests Received</h2>
              
              {enquiries.length === 0 ? (
                <p className="text-sm text-gray-400 italic">You haven&apos;t received any enquiries yet. Keep your profile detailed and active!</p>
              ) : (
                <div className="space-y-4">
                  {enquiries.map((enq) => (
                    <div key={enq.id} className="border border-gray-150 rounded-xl p-5 space-y-4">
                      
                      {/* Enq Header */}
                      <div className="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 border-b border-gray-50 pb-3">
                        <div className="space-y-0.5">
                          <h4 className="font-extrabold text-gray-900 text-sm">From Client: {enq.customer_name}</h4>
                          <div className="flex flex-wrap items-center gap-x-2.5 text-xs text-gray-400 font-medium">
                            <span>Phone: {enq.customer_phone}</span>
                            <span>•</span>
                            <span>Email: {enq.customer_email}</span>
                          </div>
                        </div>
                        <div className="flex items-center gap-2 text-xs">
                          <span className="text-gray-400">{new Date(enq.date_sent).toLocaleDateString()}</span>
                          {enq.status === "Replied" ? (
                            <span className="bg-green-100 text-green-700 font-bold px-2.5 py-0.5 rounded-full text-[10px]">
                              Replied
                            </span>
                          ) : (
                            <span className="bg-amber-100 text-amber-700 font-bold px-2.5 py-0.5 rounded-full text-[10px]">
                              Pending Reply
                            </span>
                          )}
                        </div>
                      </div>

                      {/* Content details */}
                      <div className="space-y-3">
                        <div className="bg-gray-50/50 p-3 rounded-xl border text-sm text-gray-600 leading-relaxed whitespace-pre-line">
                          &ldquo;{enq.message}&rdquo;
                        </div>

                        {/* If replied */}
                        {enq.reply ? (
                          <div className="bg-green-50/40 border border-green-100 p-3.5 rounded-xl text-sm text-gray-700">
                            <p className="font-bold text-xs text-green-800 mb-1">My Response Sent:</p>
                            <p className="whitespace-pre-line leading-relaxed">&ldquo;{enq.reply}&rdquo;</p>
                          </div>
                        ) : (
                          /* Quick replier form */
                          <div className="space-y-2 pt-2">
                            <label className="text-xs font-bold text-gray-400 uppercase tracking-wider">Write Your Reply</label>
                            <textarea
                              placeholder="Write your availability, pricing estimate, or GPS contact coordinate details..."
                              value={replyTextMap[enq.id] || ""}
                              onChange={(e) => setReplyTextMap({ ...replyTextMap, [enq.id]: e.target.value })}
                              rows={2}
                              className="w-full text-sm p-3 border border-gray-200 rounded-xl outline-none focus:border-green-500"
                            ></textarea>
                            <button
                              type="button"
                              onClick={() => handleReplyEnquiry(enq.id)}
                              disabled={submittingReplyMap[enq.id]}
                              className="bg-green-600 hover:bg-green-700 disabled:opacity-50 text-white font-bold text-xs px-4 py-2 rounded-lg shadow-sm flex items-center gap-1.5 ml-auto"
                            >
                              <Send className="h-3.5 w-3.5" />
                              <span>{submittingReplyMap[enq.id] ? "Replying..." : "Send Reply"}</span>
                            </button>
                          </div>
                        )}
                      </div>

                    </div>
                  ))}
                </div>
              )}
            </div>
          )}

          {/* 5. ARTISAN GALLERY PORTFOLIO */}
          {activeTab === "portfolio" && user.role === "artisan" && (
            <div className="bg-white border rounded-2xl p-6 shadow-sm space-y-6">
              <h2 className="text-xl font-bold text-gray-900">My Portfolio Gallery</h2>
              <p className="text-xs text-gray-400 leading-relaxed">
                Add photos showcasing your past jobs (pipes fixed, wiring setups completed, cupboards built, custom dresses sewn). pasting an image URL lets clients see your work instantly!
              </p>

              {/* Photo Adder form */}
              <form onSubmit={handleAddPhoto} className="p-4 bg-gray-50 rounded-xl border flex flex-col sm:flex-row gap-3 items-end">
                <div className="flex-1 space-y-1.5 w-full">
                  <label className="text-xs font-bold text-gray-400 uppercase tracking-wider">Image / Photo URL</label>
                  <input
                    type="url"
                    placeholder="https://images.unsplash.com/photo-..."
                    value={newPhotoUrl}
                    onChange={(e) => setNewPhotoUrl(e.target.value)}
                    className="w-full text-sm p-2 border border-gray-250 bg-white rounded-lg outline-none"
                    required
                  />
                </div>
                <button
                  type="submit"
                  disabled={addingPhoto}
                  className="w-full sm:w-auto bg-green-600 hover:bg-green-700 text-white font-bold text-xs px-5 py-3 rounded-lg flex items-center justify-center gap-1 shrink-0"
                >
                  <Plus className="h-4 w-4" />
                  <span>{addingPhoto ? "Adding..." : "Add to Gallery"}</span>
                </button>
              </form>

              {/* Photos List Grid */}
              {gallery.length === 0 ? (
                <p className="text-sm text-gray-400 italic text-center py-6">You haven&apos;t added any custom portfolio images yet.</p>
              ) : (
                <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                  {gallery.map((photo) => (
                    <div key={photo.id} className="relative group aspect-video bg-gray-50 rounded-xl overflow-hidden border">
                      <img
                        src={photo.photo_url}
                        alt="Portfolio"
                        className="w-full h-full object-cover"
                      />
                      <button
                        onClick={() => handleDeletePhoto(photo.id)}
                        className="absolute top-2 right-2 p-1.5 bg-red-600 hover:bg-red-700 text-white rounded-lg shadow opacity-0 group-hover:opacity-100 transition-opacity"
                      >
                        <Trash2 className="h-4 w-4" />
                      </button>
                    </div>
                  ))}
                </div>
              )}
            </div>
          )}

          {/* 6. ADMIN VERIFICATION APPROVER */}
          {activeTab === "approve-artisans" && user.role === "admin" && (
            <div className="bg-white border rounded-2xl p-6 shadow-sm space-y-6">
              <h2 className="text-xl font-bold text-gray-900">National Directory Verification Approvals</h2>
              <p className="text-xs text-gray-400 leading-relaxed">
                Approve newly registered Ghanaian artisans so they become visible on the public directory lists, or suspend compliant accounts.
              </p>

              <div className="overflow-x-auto">
                <table className="w-full text-sm text-left border-collapse">
                  <thead>
                    <tr className="bg-gray-50 border-b border-gray-150 text-xs font-bold text-gray-400 uppercase tracking-wider">
                      <th className="p-3.5">Artisan Details</th>
                      <th className="p-3.5">Category</th>
                      <th className="p-3.5">Experience</th>
                      <th className="p-3.5">Status</th>
                      <th className="p-3.5 text-right">Actions</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-gray-50">
                    {adminArtisans.length === 0 ? (
                      <tr>
                        <td colSpan={5} className="p-4 text-center text-gray-400 italic">No registered artisans found</td>
                      </tr>
                    ) : (
                      adminArtisans.map((artisan) => (
                        <tr key={artisan.id} className="hover:bg-gray-50/50">
                          <td className="p-3.5">
                            <div className="font-bold text-gray-900">{artisan.full_name}</div>
                            <div className="text-xs text-gray-400 font-medium">{artisan.email} • {artisan.phone}</div>
                            <div className="text-xs text-green-700 font-semibold">{artisan.district}, {artisan.region}</div>
                          </td>
                          <td className="p-3.5 text-xs font-semibold uppercase">{artisan.category_name}</td>
                          <td className="p-3.5 font-bold">{artisan.years_of_experience || 0} Yrs</td>
                          <td className="p-3.5 text-xs">
                            {artisan.is_approved === 1 ? (
                              <span className="text-green-700 bg-green-50 px-2 py-0.5 rounded font-bold">Approved</span>
                            ) : artisan.is_approved === 0 ? (
                              <span className="text-amber-700 bg-amber-50 px-2 py-0.5 rounded font-bold">Pending Approval</span>
                            ) : (
                              <span className="text-red-700 bg-red-50 px-2 py-0.5 rounded font-bold">Suspended</span>
                            )}
                          </td>
                          <td className="p-3.5 text-right space-x-1.5 shrink-0">
                            {artisan.is_approved === 0 && (
                              <button
                                onClick={() => handleAdminApprove(artisan.id, true)}
                                className="bg-green-600 hover:bg-green-700 text-white font-bold text-[10px] px-2.5 py-1.5 rounded-lg"
                              >
                                Approve
                              </button>
                            )}
                            {artisan.is_approved === 1 && (
                              <button
                                onClick={() => handleAdminApprove(artisan.id, false)}
                                className="bg-amber-600 hover:bg-amber-700 text-white font-bold text-[10px] px-2.5 py-1.5 rounded-lg"
                              >
                                Unapprove
                              </button>
                            )}
                            <button
                              onClick={() => handleAdminToggleSuspend(artisan.id)}
                              className={`font-bold text-[10px] px-2.5 py-1.5 rounded-lg ${
                                artisan.is_approved === -1
                                  ? "bg-green-100 text-green-700 hover:bg-green-200"
                                  : "bg-red-50 text-red-600 hover:bg-red-100"
                              }`}
                            >
                              {artisan.is_approved === -1 ? "Restore" : "Suspend"}
                            </button>
                          </td>
                        </tr>
                      ))
                    )}
                  </tbody>
                </table>
              </div>
            </div>
          )}

          {/* 7. ADMIN USERS CONTROL TAB */}
          {activeTab === "manage-users" && user.role === "admin" && (
            <div className="bg-white border rounded-2xl p-6 shadow-sm space-y-6">
              <h2 className="text-xl font-bold text-gray-900">Manage Registered Clients & Customers</h2>
              <p className="text-xs text-gray-400 leading-relaxed">
                Control access for standard customer/client registrations across Ghana.
              </p>

              <div className="overflow-x-auto">
                <table className="w-full text-sm text-left border-collapse">
                  <thead>
                    <tr className="bg-gray-50 border-b border-gray-150 text-xs font-bold text-gray-400 uppercase tracking-wider">
                      <th className="p-3.5">Customer Name</th>
                      <th className="p-3.5">Email</th>
                      <th className="p-3.5">Phone</th>
                      <th className="p-3.5">Region / City</th>
                      <th className="p-3.5">Status</th>
                      <th className="p-3.5 text-right">Actions</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-gray-50">
                    {adminCustomers.length === 0 ? (
                      <tr>
                        <td colSpan={6} className="p-4 text-center text-gray-400 italic">No registered customers found</td>
                      </tr>
                    ) : (
                      adminCustomers.map((cust) => (
                        <tr key={cust.id} className="hover:bg-gray-50/50">
                          <td className="p-3.5 font-bold text-gray-900">{cust.full_name}</td>
                          <td className="p-3.5">{cust.email}</td>
                          <td className="p-3.5 font-semibold text-xs text-gray-500">{cust.phone}</td>
                          <td className="p-3.5 text-xs">{cust.district}, {cust.region}</td>
                          <td className="p-3.5 text-xs">
                            {cust.is_approved === -1 ? (
                              <span className="text-red-700 bg-red-50 px-2 py-0.5 rounded font-bold">Suspended</span>
                            ) : (
                              <span className="text-green-700 bg-green-50 px-2 py-0.5 rounded font-bold">Active</span>
                            )}
                          </td>
                          <td className="p-3.5 text-right">
                            <button
                              onClick={() => handleAdminToggleSuspend(cust.id)}
                              className={`font-bold text-[10px] px-2.5 py-1.5 rounded-lg ${
                                cust.is_approved === -1
                                  ? "bg-green-100 text-green-700 hover:bg-green-200"
                                  : "bg-red-50 text-red-600 hover:bg-red-100"
                              }`}
                            >
                              {cust.is_approved === -1 ? "Reactivate" : "Suspend"}
                            </button>
                          </td>
                        </tr>
                      ))
                    )}
                  </tbody>
                </table>
              </div>
            </div>
          )}

          {/* 8. PROFILE SETTINGS TAB */}
          {activeTab === "settings" && (
            <div className="bg-white border rounded-2xl p-6 shadow-sm space-y-6">
              <h2 className="text-xl font-bold text-gray-900">Profile Settings</h2>

              {updateSuccess && (
                <div className="p-3 bg-green-50 border border-green-150 text-green-700 text-xs font-semibold rounded-xl">
                  🎉 Your profile details have been successfully saved to the platform database!
                </div>
              )}

              {updateError && (
                <div className="p-3 bg-red-50 border border-red-150 text-red-600 text-xs font-semibold rounded-xl">
                  ⚠️ {updateError}
                </div>
              )}

              <form onSubmit={handleUpdateProfile} className="space-y-4">
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <div className="space-y-1.5">
                    <label className="text-xs font-bold text-gray-400 uppercase tracking-wider">Full Name</label>
                    <input
                      type="text"
                      value={fullName}
                      onChange={(e) => setFullName(e.target.value)}
                      className="w-full text-sm p-2.5 border border-gray-200 rounded-xl outline-none focus:border-green-500"
                      required
                    />
                  </div>

                  <div className="space-y-1.5">
                    <label className="text-xs font-bold text-gray-400 uppercase tracking-wider">Email Address</label>
                    <input
                      type="email"
                      value={email}
                      onChange={(e) => setEmail(e.target.value)}
                      className="w-full text-sm p-2.5 border border-gray-200 rounded-xl outline-none focus:border-green-500"
                      required
                    />
                  </div>
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <div className="space-y-1.5">
                    <label className="text-xs font-bold text-gray-400 uppercase tracking-wider">Phone Number</label>
                    <input
                      type="text"
                      value={phone}
                      onChange={(e) => setPhone(e.target.value)}
                      className="w-full text-sm p-2.5 border border-gray-200 rounded-xl outline-none focus:border-green-500"
                      required
                    />
                  </div>

                  <div className="space-y-1.5">
                    <label className="text-xs font-bold text-gray-400 uppercase tracking-wider">Region</label>
                    <select
                      value={region}
                      onChange={(e) => setRegion(e.target.value)}
                      className="w-full text-sm p-2.5 border border-gray-200 rounded-xl bg-white outline-none text-gray-700 focus:border-green-500"
                      required
                    >
                      {ghanaRegions.map((r) => (
                        <option key={r} value={r}>
                          {r}
                        </option>
                      ))}
                    </select>
                  </div>
                </div>

                <div className="space-y-1.5">
                  <label className="text-xs font-bold text-gray-400 uppercase tracking-wider">District / City Location</label>
                  <input
                    type="text"
                    value={district}
                    onChange={(e) => setDistrict(e.target.value)}
                    className="w-full text-sm p-2.5 border border-gray-200 rounded-xl outline-none focus:border-green-500"
                    required
                  />
                </div>

                {user.role === "artisan" && (
                  <div className="space-y-4 pt-4 border-t border-gray-50 bg-green-50/10 p-4 rounded-xl border">
                    <h3 className="font-bold text-sm text-green-800">Artisan Details</h3>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                      <div className="space-y-1.5">
                        <label className="text-xs font-bold text-green-700 uppercase tracking-wider">Trade Category</label>
                        <select
                          value={tradeCategoryId}
                          onChange={(e) => setTradeCategoryId(e.target.value)}
                          className="w-full text-sm p-2 border border-gray-200 rounded-xl bg-white focus:border-green-500"
                          required
                        >
                          {categories.map((cat) => (
                            <option key={cat.id} value={cat.id}>
                              {cat.name}
                            </option>
                          ))}
                        </select>
                      </div>

                      <div className="space-y-1.5">
                        <label className="text-xs font-bold text-green-700 uppercase tracking-wider">Years of Experience</label>
                        <input
                          type="number"
                          value={yearsOfExperience}
                          onChange={(e) => setYearsOfExperience(e.target.value)}
                          className="w-full text-sm p-2 border border-gray-200 rounded-xl focus:border-green-500"
                          required
                        />
                      </div>
                    </div>

                    <div className="space-y-1.5">
                      <label className="text-xs font-bold text-green-700 uppercase tracking-wider">Professional Bio Summary</label>
                      <textarea
                        value={bio}
                        onChange={(e) => setBio(e.target.value)}
                        rows={4}
                        className="w-full text-sm p-3 border border-gray-200 rounded-xl bg-white focus:border-green-500 text-gray-700"
                      ></textarea>
                    </div>
                  </div>
                )}

                <button
                  type="submit"
                  className="bg-green-600 hover:bg-green-700 text-white font-bold text-xs px-6 py-3 rounded-xl shadow-md transition-colors"
                >
                  Save Profile Settings
                </button>
              </form>
            </div>
          )}

        </div>

      </div>
    </div>
  );
}
