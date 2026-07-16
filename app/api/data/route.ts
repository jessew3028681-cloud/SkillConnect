import { NextRequest, NextResponse } from "next/server";
import { getDatabase, saveDatabase, Category, User, Enquiry, Review, SavedArtisan, GalleryPhoto } from "@/lib/db-store";

export async function POST(req: NextRequest) {
  try {
    const body = await req.json();
    const { action } = body;
    const db = getDatabase();

    if (!action) {
      return NextResponse.json({ error: "Action is required" }, { status: 400 });
    }

    // 1. CATEGORIES
    if (action === "get_categories") {
      return NextResponse.json({ categories: db.categories });
    }

    // 2. ARTISANS
    if (action === "get_artisans") {
      const { category_id, region, experience, search, only_approved = true } = body;

      let artisans = db.users.filter((u: User) => u.role === "artisan");

      if (only_approved) {
        artisans = artisans.filter((u: User) => u.is_approved === 1);
      } else {
        // Return pending or suspended too (e.g., for admin)
      }

      if (category_id) {
        artisans = artisans.filter((u: User) => u.trade_category_id === Number(category_id));
      }

      if (region && region !== "All") {
        artisans = artisans.filter((u: User) => u.region.toLowerCase().includes(region.toLowerCase()));
      }

      if (experience) {
        artisans = artisans.filter((u: User) => (u.years_of_experience || 0) >= Number(experience));
      }

      if (search) {
        const query = search.toLowerCase();
        artisans = artisans.filter(
          (u: User) =>
            u.full_name.toLowerCase().includes(query) ||
            (u.bio && u.bio.toLowerCase().includes(query)) ||
            u.district.toLowerCase().includes(query)
        );
      }

      // Map category name and average reviews to each artisan
      const mappedArtisans = artisans.map((artisan: User) => {
        const category = db.categories.find((c: Category) => c.id === artisan.trade_category_id);
        const artisanReviews = db.reviews.filter((r: Review) => r.artisan_id === artisan.id);
        const averageRating =
          artisanReviews.length > 0
            ? artisanReviews.reduce((sum: number, r: Review) => sum + r.rating, 0) / artisanReviews.length
            : 0;

        return {
          ...artisan,
          category_name: category ? category.name : "General Artisan",
          category_icon: category ? category.icon : "fa-solid fa-screwdriver-wrench",
          reviews_count: artisanReviews.length,
          rating: Number(averageRating.toFixed(1)),
        };
      });

      return NextResponse.json({ artisans: mappedArtisans });
    }

    if (action === "get_artisan_detail") {
      const { id, viewer_id } = body;
      const artisan = db.users.find((u: User) => u.id === Number(id) && u.role === "artisan");

      if (!artisan) {
        return NextResponse.json({ error: "Artisan not found" }, { status: 404 });
      }

      // Increment profile views if viewer is not the artisan themselves
      if (viewer_id && Number(viewer_id) !== artisan.id) {
        artisan.profile_views = (artisan.profile_views || 0) + 1;
        saveDatabase(db);
      }

      const category = db.categories.find((c: Category) => c.id === artisan.trade_category_id);
      const gallery = db.gallery_photos.filter((p: GalleryPhoto) => p.artisan_id === artisan.id);

      // Get reviews with reviewer info
      const reviews = db.reviews
        .filter((r: Review) => r.artisan_id === artisan.id)
        .map((r: Review) => {
          const reviewer = db.users.find((u: User) => u.id === r.customer_id);
          return {
            ...r,
            customer_name: reviewer ? reviewer.full_name : "Anonymous Client",
          };
        });

      const averageRating =
        reviews.length > 0
          ? reviews.reduce((sum: number, r: any) => sum + r.rating, 0) / reviews.length
          : 0;

      return NextResponse.json({
        artisan: {
          ...artisan,
          category_name: category ? category.name : "General Artisan",
          category_icon: category ? category.icon : "fa-solid fa-screwdriver-wrench",
          reviews_count: reviews.length,
          rating: Number(averageRating.toFixed(1)),
        },
        gallery,
        reviews,
      });
    }

    // 3. ENQUIRIES (BOOKINGS)
    if (action === "get_enquiries") {
      const { user_id, role } = body;
      if (!user_id || !role) {
        return NextResponse.json({ error: "user_id and role are required" }, { status: 400 });
      }

      let enquiries = [];
      if (role === "customer") {
        enquiries = db.enquiries.filter((e: Enquiry) => e.customer_id === Number(user_id));
      } else if (role === "artisan") {
        enquiries = db.enquiries.filter((e: Enquiry) => e.artisan_id === Number(user_id));
      } else if (role === "admin") {
        enquiries = db.enquiries;
      }

      // Map sender/receiver names
      const mappedEnquiries = enquiries.map((e: Enquiry) => {
        const customer = db.users.find((u: User) => u.id === e.customer_id);
        const artisan = db.users.find((u: User) => u.id === e.artisan_id);
        const category = artisan ? db.categories.find((c: Category) => c.id === artisan.trade_category_id) : null;

        return {
          ...e,
          customer_name: customer ? customer.full_name : "Deleted Client",
          customer_phone: customer ? customer.phone : "N/A",
          customer_email: customer ? customer.email : "N/A",
          artisan_name: artisan ? artisan.full_name : "Deleted Artisan",
          artisan_phone: artisan ? artisan.phone : "N/A",
          artisan_category: category ? category.name : "General Artisan",
        };
      });

      // Sort by date_sent descending
      mappedEnquiries.sort((a: any, b: any) => new Date(b.date_sent).getTime() - new Date(a.date_sent).getTime());

      return NextResponse.json({ enquiries: mappedEnquiries });
    }

    if (action === "add_enquiry") {
      const { customer_id, artisan_id, message } = body;
      if (!customer_id || !artisan_id || !message) {
        return NextResponse.json({ error: "Missing required booking details" }, { status: 400 });
      }

      const newId = db.enquiries.reduce((max: number, e: Enquiry) => (e.id > max ? e.id : max), 0) + 1;
      const newEnquiry: Enquiry = {
        id: newId,
        customer_id: Number(customer_id),
        artisan_id: Number(artisan_id),
        message,
        status: "Pending",
        date_sent: new Date().toISOString(),
      };

      db.enquiries.push(newEnquiry);
      saveDatabase(db);

      return NextResponse.json({ success: true, enquiry: newEnquiry });
    }

    if (action === "reply_enquiry") {
      const { enquiry_id, reply } = body;
      if (!enquiry_id || !reply) {
        return NextResponse.json({ error: "Enquiry ID and reply message are required" }, { status: 400 });
      }

      const enquiry = db.enquiries.find((e: Enquiry) => e.id === Number(enquiry_id));
      if (!enquiry) {
        return NextResponse.json({ error: "Enquiry not found" }, { status: 404 });
      }

      enquiry.reply = reply;
      enquiry.status = "Replied";
      saveDatabase(db);

      return NextResponse.json({ success: true, enquiry });
    }

    // 4. REVIEWS
    if (action === "add_review") {
      const { customer_id, artisan_id, rating, text } = body;
      if (!customer_id || !artisan_id || !rating || !text) {
        return NextResponse.json({ error: "Rating and review comment are required" }, { status: 400 });
      }

      // Check if user already reviewed this artisan
      const existingReviewIndex = db.reviews.findIndex(
        (r: Review) => r.customer_id === Number(customer_id) && r.artisan_id === Number(artisan_id)
      );

      if (existingReviewIndex !== -1) {
        // Update review
        db.reviews[existingReviewIndex].rating = Number(rating);
        db.reviews[existingReviewIndex].text = text;
        db.reviews[existingReviewIndex].date_created = new Date().toISOString();
      } else {
        // Create new
        const newId = db.reviews.reduce((max: number, r: Review) => (r.id > max ? r.id : max), 0) + 1;
        db.reviews.push({
          id: newId,
          customer_id: Number(customer_id),
          artisan_id: Number(artisan_id),
          rating: Number(rating),
          text,
          date_created: new Date().toISOString(),
        });
      }

      saveDatabase(db);
      return NextResponse.json({ success: true });
    }

    if (action === "delete_review") {
      const { review_id } = body;
      const index = db.reviews.findIndex((r: Review) => r.id === Number(review_id));
      if (index === -1) {
        return NextResponse.json({ error: "Review not found" }, { status: 404 });
      }

      db.reviews.splice(index, 1);
      saveDatabase(db);
      return NextResponse.json({ success: true });
    }

    // 5. SAVED ARTISANS
    if (action === "get_saved_artisans") {
      const { customer_id } = body;
      if (!customer_id) {
        return NextResponse.json({ error: "customer_id is required" }, { status: 400 });
      }

      const savedIds = db.saved_artisans
        .filter((s: SavedArtisan) => s.customer_id === Number(customer_id))
        .map((s: SavedArtisan) => s.artisan_id);

      const savedArtisans = db.users
        .filter((u: User) => u.role === "artisan" && savedIds.includes(u.id))
        .map((artisan: User) => {
          const category = db.categories.find((c: Category) => c.id === artisan.trade_category_id);
          const artisanReviews = db.reviews.filter((r: Review) => r.artisan_id === artisan.id);
          const averageRating =
            artisanReviews.length > 0
              ? artisanReviews.reduce((sum: number, r: Review) => sum + r.rating, 0) / artisanReviews.length
              : 0;

          return {
            ...artisan,
            category_name: category ? category.name : "General Artisan",
            category_icon: category ? category.icon : "fa-solid fa-screwdriver-wrench",
            reviews_count: artisanReviews.length,
            rating: Number(averageRating.toFixed(1)),
          };
        });

      return NextResponse.json({ saved_artisans: savedArtisans });
    }

    if (action === "toggle_save_artisan") {
      const { customer_id, artisan_id } = body;
      if (!customer_id || !artisan_id) {
        return NextResponse.json({ error: "customer_id and artisan_id are required" }, { status: 400 });
      }

      const index = db.saved_artisans.findIndex(
        (s: SavedArtisan) => s.customer_id === Number(customer_id) && s.artisan_id === Number(artisan_id)
      );

      let is_saved = false;
      if (index !== -1) {
        db.saved_artisans.splice(index, 1);
      } else {
        const newId = db.saved_artisans.reduce((max: number, s: SavedArtisan) => (s.id > max ? s.id : max), 0) + 1;
        db.saved_artisans.push({
          id: newId,
          customer_id: Number(customer_id),
          artisan_id: Number(artisan_id),
        });
        is_saved = true;
      }

      saveDatabase(db);
      return NextResponse.json({ success: true, is_saved });
    }

    if (action === "check_saved_artisan") {
      const { customer_id, artisan_id } = body;
      const saved = db.saved_artisans.some(
        (s: SavedArtisan) => s.customer_id === Number(customer_id) && s.artisan_id === Number(artisan_id)
      );
      return NextResponse.json({ is_saved: saved });
    }

    // 6. GALLERY
    if (action === "add_gallery_photo") {
      const { artisan_id, photo_url } = body;
      if (!artisan_id || !photo_url) {
        return NextResponse.json({ error: "artisan_id and photo_url are required" }, { status: 400 });
      }

      const newId = db.gallery_photos.reduce((max: number, p: GalleryPhoto) => (p.id > max ? p.id : max), 0) + 1;
      const newPhoto: GalleryPhoto = {
        id: newId,
        artisan_id: Number(artisan_id),
        photo_url,
      };

      db.gallery_photos.push(newPhoto);
      saveDatabase(db);

      return NextResponse.json({ success: true, photo: newPhoto });
    }

    if (action === "delete_gallery_photo") {
      const { photo_id } = body;
      const index = db.gallery_photos.findIndex((p: GalleryPhoto) => p.id === Number(photo_id));
      if (index === -1) {
        return NextResponse.json({ error: "Photo not found" }, { status: 404 });
      }

      db.gallery_photos.splice(index, 1);
      saveDatabase(db);
      return NextResponse.json({ success: true });
    }

    // 7. USER PROFILE UPDATE
    if (action === "update_profile") {
      const { user_id, full_name, email, phone, region, district, bio, trade_category_id, years_of_experience, profile_photo } = body;
      const user = db.users.find((u: User) => u.id === Number(user_id));

      if (!user) {
        return NextResponse.json({ error: "User not found" }, { status: 404 });
      }

      if (full_name) user.full_name = full_name;
      if (email) user.email = email;
      if (phone) user.phone = phone;
      if (region) user.region = region;
      if (district) user.district = district;

      if (user.role === "artisan") {
        if (bio !== undefined) user.bio = bio;
        if (trade_category_id !== undefined) user.trade_category_id = Number(trade_category_id);
        if (years_of_experience !== undefined) user.years_of_experience = Number(years_of_experience);
        if (profile_photo !== undefined) user.profile_photo = profile_photo;
      }

      saveDatabase(db);

      const { password: _, ...safeUser } = user;
      return NextResponse.json({ success: true, user: safeUser });
    }

    // 8. ADMIN ACTIONS
    if (action === "admin_get_stats") {
      const stats = {
        total_users: db.users.length,
        total_customers: db.users.filter((u: User) => u.role === "customer").length,
        total_artisans: db.users.filter((u: User) => u.role === "artisan").length,
        pending_artisans: db.users.filter((u: User) => u.role === "artisan" && u.is_approved === 0).length,
        approved_artisans: db.users.filter((u: User) => u.role === "artisan" && u.is_approved === 1).length,
        suspended_users: db.users.filter((u: User) => u.is_approved === -1).length,
        total_enquiries: db.enquiries.length,
        total_reviews: db.reviews.length,
      };

      const artisansList = db.users
        .filter((u: User) => u.role === "artisan")
        .map((artisan: User) => {
          const cat = db.categories.find((c: Category) => c.id === artisan.trade_category_id);
          return {
            ...artisan,
            category_name: cat ? cat.name : "N/A",
          };
        });

      const customersList = db.users.filter((u: User) => u.role === "customer");

      return NextResponse.json({ stats, artisans: artisansList, customers: customersList });
    }

    if (action === "admin_approve_artisan") {
      const { artisan_id, approve } = body; // approve: true or false (false sets to suspension or pending)
      const user = db.users.find((u: User) => u.id === Number(artisan_id) && u.role === "artisan");

      if (!user) {
        return NextResponse.json({ error: "Artisan not found" }, { status: 404 });
      }

      user.is_approved = approve ? 1 : 0;
      saveDatabase(db);

      return NextResponse.json({ success: true });
    }

    if (action === "admin_toggle_suspend") {
      const { user_id } = body;
      const user = db.users.find((u: User) => u.id === Number(user_id));

      if (!user) {
        return NextResponse.json({ error: "User not found" }, { status: 404 });
      }

      if (user.is_approved === -1) {
        user.is_approved = user.role === "artisan" ? 0 : 1; // back to pending for artisan, approved for customer
      } else {
        user.is_approved = -1; // suspend
      }

      saveDatabase(db);
      return NextResponse.json({ success: true, is_approved: user.is_approved });
    }

    return NextResponse.json({ error: "Invalid action type" }, { status: 400 });
  } catch (error: any) {
    return NextResponse.json({ error: error.message || "Server error" }, { status: 500 });
  }
}
