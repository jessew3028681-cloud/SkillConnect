import { NextRequest, NextResponse } from "next/server";
import { getDatabase, saveDatabase, User } from "@/lib/db-store";

export async function POST(req: NextRequest) {
  try {
    const body = await req.json();
    const { action, email, password, full_name, phone, region, district, role, trade_category_id, years_of_experience, bio } = body;
    const db = getDatabase();

    if (action === "login") {
      if (!email || !password) {
        return NextResponse.json({ error: "Email and password are required" }, { status: 400 });
      }

      const user = db.users.find(
        (u: User) => u.email.toLowerCase() === email.toLowerCase() && u.password === password
      );

      if (!user) {
        return NextResponse.json({ error: "Invalid email or password" }, { status: 401 });
      }

      if (user.is_approved === -1) {
        return NextResponse.json({ error: "Your account has been suspended by the administrator." }, { status: 403 });
      }

      // Remove password before returning
      const { password: _, ...safeUser } = user;
      return NextResponse.json({ user: safeUser });
    }

    if (action === "register") {
      if (!email || !password || !full_name || !phone || !region || !district || !role) {
        return NextResponse.json({ error: "All standard fields are required" }, { status: 400 });
      }

      // Check if email already exists
      const exists = db.users.some((u: User) => u.email.toLowerCase() === email.toLowerCase());
      if (exists) {
        return NextResponse.json({ error: "Email address is already registered" }, { status: 400 });
      }

      const newUserId = db.users.reduce((max: number, u: User) => (u.id > max ? u.id : max), 0) + 1;

      const newUser: User = {
        id: newUserId,
        full_name,
        email,
        phone,
        region,
        district,
        role: role as "customer" | "artisan",
        password,
        is_approved: role === "artisan" ? 0 : 1, // Artisans need admin approval, customers are auto-approved
        profile_views: 0,
        created_at: new Date().toISOString(),
      };

      if (role === "artisan") {
        newUser.trade_category_id = Number(trade_category_id) || undefined;
        newUser.years_of_experience = Number(years_of_experience) || 0;
        newUser.bio = bio || "";
        newUser.profile_photo = `https://picsum.photos/seed/artisan-${newUserId}/150/150`;
      }

      db.users.push(newUser);
      saveDatabase(db);

      const { password: _, ...safeUser } = newUser;
      return NextResponse.json({ user: safeUser });
    }

    if (action === "get_user") {
      const { id } = body;
      const user = db.users.find((u: User) => u.id === Number(id));
      if (!user) {
        return NextResponse.json({ error: "User not found" }, { status: 404 });
      }
      const { password: _, ...safeUser } = user;
      return NextResponse.json({ user: safeUser });
    }

    return NextResponse.json({ error: "Invalid action" }, { status: 400 });
  } catch (error: any) {
    return NextResponse.json({ error: error.message || "Server error" }, { status: 500 });
  }
}
