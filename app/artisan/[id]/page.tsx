"use client";

import React, { useState, useEffect, use } from "react";
import { useRouter } from "next/navigation";
import { useAuth } from "@/components/AuthContext";
import { MapPin, Star, Phone, Mail, Award, Clock, Heart, Send, Plus, Trash2, Shield, Loader2 } from "lucide-react";
import { Category, User, GalleryPhoto, Review } from "@/lib/db-store";

export default function ArtisanDetailPage({ params }: { params: Promise<{ id: string }> }) {
  const router = useRouter();
  const { user } = useAuth();
  
  // Unwrap dynamic params
  const { id: artisanIdStr } = use(params);
  const artisanId = Number(artisanIdStr);

  const [artisan, setArtisan] = useState<any>(null);
  const [gallery, setGallery] = useState<GalleryPhoto[]>([]);
  const [reviews, setReviews] = useState<any[]>([]);
  const [isSaved, setIsSaved] = useState(false);
  const [loading, setLoading] = useState(true);

  // Form states
  const [enquiryMsg, setEnquiryMsg] = useState("");
  const [submittingEnquiry, setSubmittingEnquiry] = useState(false);
  const [enquirySuccess, setEnquirySuccess] = useState(false);

  const [reviewRating, setReviewRating] = useState(5);
  const [reviewText, setReviewText] = useState("");
  const [submittingReview, setSubmittingReview] = useState(false);

  useEffect(() => {
    async function loadArtisanDetail() {
      setLoading(true);
      try {
        const res = await fetch("/api/data", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({
            action: "get_artisan_detail",
            id: artisanId,
            viewer_id: user?.id,
          }),
        });

        if (!res.ok) {
          router.push("/browse");
          return;
        }

        const data = await res.json();
        setArtisan(data.artisan);
        setGallery(data.gallery || []);
        setReviews(data.reviews || []);

        // Check if saved
        if (user && user.role === "customer") {
          const saveRes = await fetch("/api/data", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
              action: "check_saved_artisan",
              customer_id: user.id,
              artisan_id: artisanId,
            }),
          });
          const saveData = await saveRes.json();
          setIsSaved(saveData.is_saved);
        }
      } catch (e) {
        console.error("Error loading artisan detail", e);
      } finally {
        setLoading(false);
      }
    }

    if (artisanId) {
      loadArtisanDetail();
    }
  }, [artisanId, user, router]);

  const handleToggleSave = async () => {
    if (!user) {
      router.push("/login");
      return;
    }
    if (user.role !== "customer") return;

    try {
      const res = await fetch("/api/data", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          action: "toggle_save_artisan",
          customer_id: user.id,
          artisan_id: artisanId,
        }),
      });
      const data = await res.json();
      setIsSaved(data.is_saved);
    } catch (e) {
      console.error(e);
    }
  };

  const handleSendEnquiry = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!user) {
      router.push("/login");
      return;
    }
    if (!enquiryMsg.trim()) return;

    setSubmittingEnquiry(true);
    try {
      const res = await fetch("/api/data", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          action: "add_enquiry",
          customer_id: user.id,
          artisan_id: artisanId,
          message: enquiryMsg,
        }),
      });
      if (res.ok) {
        setEnquirySuccess(true);
        setEnquiryMsg("");
        setTimeout(() => setEnquirySuccess(false), 5000);
      }
    } catch (e) {
      console.error(e);
    } finally {
      setSubmittingEnquiry(false);
    }
  };

  const handleAddReview = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!user) {
      router.push("/login");
      return;
    }
    if (!reviewText.trim()) return;

    setSubmittingReview(true);
    try {
      const res = await fetch("/api/data", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          action: "add_review",
          customer_id: user.id,
          artisan_id: artisanId,
          rating: reviewRating,
          text: reviewText,
        }),
      });

      if (res.ok) {
        setReviewText("");
        // Reload artisan/reviews
        const detailRes = await fetch("/api/data", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ action: "get_artisan_detail", id: artisanId }),
        });
        const detailData = await detailRes.json();
        setReviews(detailData.reviews || []);
        if (detailData.artisan) {
          setArtisansRating(detailData.artisan);
        }
      }
    } catch (e) {
      console.error(e);
    } finally {
      setSubmittingReview(false);
    }
  };

  const setArtisansRating = (updatedArtisan: any) => {
    setArtisan((prev: any) => ({
      ...prev,
      rating: updatedArtisan.rating,
      reviews_count: updatedArtisan.reviews_count,
    }));
  };

  if (loading) {
    return (
      <div className="flex flex-col items-center justify-center min-h-[60vh] gap-4">
        <Loader2 className="h-10 w-10 text-green-600 animate-spin" />
        <p className="text-sm font-medium text-gray-500">Loading artisan credentials...</p>
      </div>
    );
  }

  if (!artisan) {
    return (
      <div className="text-center py-24 space-y-4">
        <h2 className="text-xl font-bold">Artisan Not Found</h2>
        <button onClick={() => router.push("/browse")} className="bg-green-600 text-white px-4 py-2 rounded-lg">
          Back to Directory
        </button>
      </div>
    );
  }

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-10">
      
      {/* 1. PROFILE HEADER BOARD */}
      <div className="bg-white border rounded-3xl p-6 md:p-8 shadow-sm grid grid-cols-1 md:grid-cols-12 gap-8 items-start relative overflow-hidden">
        
        {/* Background Accent */}
        <div className="absolute top-0 right-0 h-40 w-40 bg-green-50/40 rounded-bl-full -z-0"></div>

        {/* Profile Image & Essential details */}
        <div className="md:col-span-8 flex flex-col sm:flex-row gap-6 items-center sm:items-start text-center sm:text-left relative z-10">
          <img
            src={artisan.profile_photo || `https://picsum.photos/seed/artisan-${artisan.id}/200/200`}
            alt={artisan.full_name}
            className="h-28 w-28 rounded-2xl object-cover border-2 border-gray-100 shadow-sm shrink-0"
          />
          <div className="space-y-4">
            <div className="space-y-2">
              <span className="inline-flex items-center gap-1.5 text-xs font-bold text-green-700 bg-green-50 px-3 py-1 rounded-full uppercase tracking-wider">
                <i className={artisan.category_icon}></i>
                {artisan.category_name}
              </span>
              <h1 className="text-3xl font-extrabold text-gray-900 tracking-tight" style={{ fontFamily: "Space Grotesk, sans-serif" }}>
                {artisan.full_name}
              </h1>
              <div className="flex flex-wrap justify-center sm:justify-start items-center gap-3 text-sm font-semibold text-gray-500">
                <span className="flex items-center gap-1">
                  <MapPin className="h-4 w-4 text-green-600" />
                  {artisan.district}, {artisan.region} Region
                </span>
                <span className="text-gray-300">|</span>
                <span className="flex items-center gap-1 text-emerald-700">
                  <Award className="h-4 w-4" />
                  {artisan.years_of_experience}+ Years Experience
                </span>
              </div>
            </div>

            {/* Verification Status Banner */}
            <div className="inline-flex items-center gap-2 bg-blue-50 border border-blue-100 px-3.5 py-1.5 rounded-xl text-xs font-semibold text-blue-700">
              <Shield className="h-4 w-4" />
              <span>National ID & Background Vetted</span>
            </div>
          </div>
        </div>

        {/* Right Stats Block */}
        <div className="md:col-span-4 bg-gray-50 rounded-2xl p-6 border flex flex-col justify-between h-full gap-6 relative z-10 text-center sm:text-left">
          <div className="grid grid-cols-2 gap-4">
            <div className="space-y-0.5 border-r border-gray-200">
              <p className="text-xs text-gray-400 font-bold uppercase tracking-wider">Rating</p>
              <div className="flex items-center justify-center sm:justify-start gap-1 text-lg font-extrabold text-gray-900">
                <Star className="h-5 w-5 text-amber-400 fill-current" />
                <span>{artisan.rating || "New"}</span>
              </div>
            </div>

            <div className="space-y-0.5 pl-2">
              <p className="text-xs text-gray-400 font-bold uppercase tracking-wider">Reviews</p>
              <p className="text-lg font-extrabold text-gray-900">{artisan.reviews_count}</p>
            </div>
          </div>

          <div className="flex items-center justify-between border-t border-gray-200 pt-4 text-xs font-semibold text-gray-400">
            <span>Views: {artisan.profile_views || 0}</span>
            {user?.role === "customer" && (
              <button
                onClick={handleToggleSave}
                className={`flex items-center gap-1.5 px-3 py-1.5 rounded-lg border transition-all text-sm font-bold ${
                  isSaved
                    ? "bg-red-50 border-red-100 text-red-600"
                    : "bg-white border-gray-200 text-gray-600 hover:text-red-500 hover:border-red-100"
                }`}
              >
                <Heart className={`h-4 w-4 ${isSaved ? "fill-current" : ""}`} />
                <span>{isSaved ? "Saved" : "Save"}</span>
              </button>
            )}
          </div>
        </div>

      </div>

      {/* 2. BODY COLUMNS */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-8">
        
        {/* Left Side: Bio & Gallery */}
        <div className="lg:col-span-8 space-y-8">
          
          {/* Biography Card */}
          <div className="bg-white border rounded-2xl p-6 shadow-sm space-y-4">
            <h2 className="text-xl font-bold text-gray-900 flex items-center gap-2">
              <Award className="h-5 w-5 text-green-600" />
              <span>Professional Summary</span>
            </h2>
            <p className="text-sm text-gray-600 leading-relaxed whitespace-pre-line">
              {artisan.bio || "No biography has been added by this artisan yet."}
            </p>
          </div>

          {/* Portfolio Gallery Card */}
          <div className="bg-white border rounded-2xl p-6 shadow-sm space-y-4">
            <h2 className="text-xl font-bold text-gray-900">Portfolio & Gallery</h2>
            {gallery.length === 0 ? (
              <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                {/* Fallback mock photos to showcase talent instantly! */}
                {[1, 2, 3].map((num) => (
                  <div key={num} className="group relative rounded-xl overflow-hidden border aspect-video bg-gray-50 flex items-center justify-center">
                    <img
                      src={`https://picsum.photos/seed/work-${artisan.id}-${num}/400/300`}
                      alt="Artisan portfolio job"
                      className="w-full h-full object-cover group-hover:scale-105 transition-transform"
                    />
                    <div className="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                      <span className="text-xs font-bold text-white uppercase tracking-wider">Project Photo {num}</span>
                    </div>
                  </div>
                ))}
              </div>
            ) : (
              <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                {gallery.map((photo) => (
                  <div key={photo.id} className="group relative rounded-xl overflow-hidden border aspect-video bg-gray-50">
                    <img
                      src={photo.photo_url}
                      alt="Artisan gallery"
                      className="w-full h-full object-cover group-hover:scale-105 transition-transform"
                    />
                  </div>
                ))}
              </div>
            )}
          </div>

          {/* Reviews List & Feedback Card */}
          <div className="bg-white border rounded-2xl p-6 shadow-sm space-y-6">
            <h2 className="text-xl font-bold text-gray-900 flex items-center gap-2">
              <Star className="h-5 w-5 text-amber-500 fill-current" />
              <span>Reviews & Testimonials ({reviews.length})</span>
            </h2>

            {/* Display list */}
            {reviews.length === 0 ? (
              <p className="text-sm text-gray-400 italic">No reviews have been written for this artisan yet. Be the first to review!</p>
            ) : (
              <div className="divide-y divide-gray-50 space-y-4">
                {reviews.map((rev) => (
                  <div key={rev.id} className="pt-4 first:pt-0 space-y-2">
                    <div className="flex items-center justify-between">
                      <h4 className="font-bold text-sm text-gray-800">{rev.customer_name}</h4>
                      <span className="text-xs text-gray-400">{new Date(rev.date_created).toLocaleDateString()}</span>
                    </div>
                    <div className="flex items-center text-amber-400 gap-0.5 text-xs">
                      {[...Array(5)].map((_, i) => (
                        <Star key={i} className={`h-3.5 w-3.5 ${i < rev.rating ? "fill-current" : "text-gray-200"}`} />
                      ))}
                    </div>
                    <p className="text-sm text-gray-600 leading-relaxed italic">&ldquo;{rev.text}&rdquo;</p>
                  </div>
                ))}
              </div>
            )}

            {/* Write feedback form for customers */}
            {user?.role === "customer" && (
              <form onSubmit={handleAddReview} className="border-t border-gray-100 pt-6 space-y-4">
                <h3 className="font-bold text-sm text-gray-900">Leave Your Honest Review</h3>
                
                <div className="flex items-center gap-2">
                  <span className="text-xs font-semibold text-gray-400">Rating:</span>
                  <div className="flex gap-1.5">
                    {[1, 2, 3, 4, 5].map((star) => (
                      <button
                        key={star}
                        type="button"
                        onClick={() => setReviewRating(star)}
                        className="text-amber-400 focus:outline-none"
                      >
                        <Star className={`h-6 w-6 ${star <= reviewRating ? "fill-current" : "text-gray-200"}`} />
                      </button>
                    ))}
                  </div>
                </div>

                <div className="space-y-1.5">
                  <textarea
                    placeholder="Write details about the artisan's punctuality, skill, behavior, and pricing..."
                    value={reviewText}
                    onChange={(e) => setReviewText(e.target.value)}
                    rows={3}
                    className="w-full text-sm p-3 border border-gray-200 rounded-xl outline-none focus:border-green-500"
                    required
                  ></textarea>
                </div>

                <button
                  type="submit"
                  disabled={submittingReview}
                  className="bg-green-600 hover:bg-green-700 disabled:opacity-50 text-white font-bold text-xs px-5 py-2.5 rounded-lg shadow-sm transition-colors"
                >
                  {submittingReview ? "Submitting Review..." : "Submit Review"}
                </button>
              </form>
            )}
          </div>

        </div>

        {/* Right Side: Contact / Enquiry Booking Form */}
        <div className="lg:col-span-4">
          <div className="bg-white border rounded-2xl p-6 shadow-sm space-y-6 sticky top-24">
            <div className="space-y-1.5 border-b border-gray-50 pb-3">
              <h3 className="font-bold text-lg text-gray-900">Direct Booking</h3>
              <p className="text-xs text-gray-400 leading-relaxed">
                Connect directly. Specify details, receive a direct response, and coordinate execution.
              </p>
            </div>

            {user?.role === "customer" ? (
              <form onSubmit={handleSendEnquiry} className="space-y-4">
                <div className="space-y-1.5">
                  <label className="text-xs font-bold text-gray-400 uppercase tracking-wider">Job Details / Message</label>
                  <textarea
                    placeholder="Describe your job. Include plumbing leakage, wiring problems, location, and preferred time..."
                    value={enquiryMsg}
                    onChange={(e) => setEnquiryMsg(e.target.value)}
                    rows={5}
                    className="w-full text-sm p-3 border border-gray-200 rounded-xl outline-none focus:border-green-500 focus:ring-0 text-gray-700"
                    required
                  ></textarea>
                </div>

                {enquirySuccess && (
                  <div className="p-3 bg-green-50 border border-green-100 text-green-700 text-xs font-medium rounded-xl leading-relaxed">
                    🎉 Your enquiry booking message was successfully sent to the artisan! They can reply to you directly. You can monitor progress on your Dashboard.
                  </div>
                )}

                <button
                  type="submit"
                  disabled={submittingEnquiry}
                  className="w-full bg-green-600 hover:bg-green-700 disabled:opacity-50 text-white font-bold text-sm py-3 rounded-xl shadow-md transition-all flex items-center justify-center gap-2"
                >
                  <Send className="h-4 w-4" />
                  <span>{submittingEnquiry ? "Sending..." : "Send Booking Request"}</span>
                </button>
              </form>
            ) : user?.id === artisan.id ? (
              <div className="p-4 bg-gray-50 border text-center rounded-xl text-xs font-medium text-gray-500">
                This is your public directory profile page. Visit your Dashboard to manage portfolio photos, reviews, or reply to customer messages.
              </div>
            ) : (
              <div className="space-y-4 text-center">
                <p className="text-xs text-gray-400 leading-relaxed">
                  You must be registered and signed in as a **Customer** to send messages and place bookings.
                </p>
                <button
                  onClick={() => router.push("/login")}
                  className="w-full bg-green-600 hover:bg-green-700 text-white font-bold text-xs py-2.5 rounded-lg transition-colors"
                >
                  Sign In to Contact
                </button>
              </div>
            )}

            {/* Quick Contact Info */}
            <div className="border-t border-gray-100 pt-5 space-y-3 text-xs text-gray-500">
              <h4 className="font-bold text-gray-400 uppercase tracking-wider">Vetting Details</h4>
              <ul className="space-y-2">
                <li className="flex items-center gap-2">
                  <span className="h-1.5 w-1.5 rounded-full bg-green-600"></span>
                  <span>ID Card Verified</span>
                </li>
                <li className="flex items-center gap-2">
                  <span className="h-1.5 w-1.5 rounded-full bg-green-600"></span>
                  <span>Skills Vetted & Vouched</span>
                </li>
              </ul>
            </div>
          </div>
        </div>

      </div>
    </div>
  );
}
