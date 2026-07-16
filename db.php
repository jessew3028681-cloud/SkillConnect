<?php
// db.php - Database connection and bootstrapping for local environments

$db_file = __DIR__ . '/skillsconnect.sqlite';
$is_sqlite = true;

try {
    if ($is_sqlite) {
        $pdo = new PDO("sqlite:" . $db_file);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Bootstrap tables if SQLite database is newly created
        $pdo->exec("CREATE TABLE IF NOT EXISTS categories (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            icon TEXT NOT NULL
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            full_name TEXT NOT NULL,
            email TEXT UNIQUE NOT NULL,
            phone TEXT NOT NULL,
            region TEXT NOT NULL,
            district TEXT NOT NULL,
            role TEXT NOT NULL, -- customer, artisan, admin
            password TEXT NOT NULL,
            profile_photo TEXT,
            bio TEXT,
            trade_category_id INTEGER,
            years_of_experience INTEGER,
            is_approved INTEGER DEFAULT 0, -- 0=pending, 1=approved, 2=suspended
            profile_views INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS enquiries (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            customer_id INTEGER NOT NULL,
            artisan_id INTEGER NOT NULL,
            message TEXT NOT NULL,
            reply TEXT,
            status TEXT DEFAULT 'Pending', -- Pending, Replied
            date_sent DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS reviews (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            customer_id INTEGER NOT NULL,
            artisan_id INTEGER NOT NULL,
            rating INTEGER NOT NULL,
            text TEXT NOT NULL,
            date_created DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS saved_artisans (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            customer_id INTEGER NOT NULL,
            artisan_id INTEGER NOT NULL
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS gallery_photos (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            artisan_id INTEGER NOT NULL,
            photo_url TEXT NOT NULL
        )");

        // Seed initial categories if empty
        $count = $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
        if ($count == 0) {
            $categories = [
                [1, 'Plumber', 'fa-solid fa-faucet'],
                [2, 'Electrician', 'fa-solid fa-bolt'],
                [3, 'Carpenter', 'fa-solid fa-hammer'],
                [4, 'Mason', 'fa-solid fa-trowel'],
                [5, 'Tailor', 'fa-solid fa-scissors'],
                [6, 'Hairdresser', 'fa-solid fa-scissors'],
                [7, 'Painter', 'fa-solid fa-paint-roller'],
                [8, 'Welder', 'fa-solid fa-fire'],
                [9, 'Mechanic', 'fa-solid fa-wrench'],
                [10, 'Fashion Designer', 'fa-solid fa-shirt']
            ];
            $stmt = $pdo->prepare("INSERT INTO categories (id, name, icon) VALUES (?, ?, ?)");
            foreach ($categories as $cat) {
                $stmt->execute($cat);
            }
        }

        // Seed initial users if empty
        $countUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        if ($countUsers == 0) {
            $users = [
                [1, 'Emmanuel Mensah', 'emmanuel@example.com', '+233 24 123 4567', 'Greater Accra', 'Accra Metropolitan', 'artisan', 'password123', 'https://picsum.photos/seed/emmanuel/150/150', 'Professional plumber with over 8 years of experience in leak detection, bathroom installations, and emergency plumbing across Accra.', 1, 8, 1, 124],
                [2, 'Abena Osei', 'abena@example.com', '+233 20 987 6543', 'Ashanti', 'Kumasi Metropolitan', 'artisan', 'password123', 'https://picsum.photos/seed/abena/150/150', 'Expert hairdresser and bridal makeup artist specializing in natural hair care, custom wigs, and traditional braiding. Book your session today!', 6, 5, 1, 95],
                [3, 'Kofi Boateng', 'kofi@example.com', '+233 54 555 1234', 'Eastern', 'New Juaben Municipal (Koforidua)', 'artisan', 'password123', '', 'Certified electrician. Handling home wiring, industrial installations, generator setups, and socket repairs. Quick and highly reliable service.', 2, 12, 1, 210],
                [4, 'Kwame Nkrumah', 'admin@skillsconnect.gov.gh', '+233 30 211 2233', 'Greater Accra', 'Accra Metropolitan', 'admin', 'adminpassword', '', '', null, null, 1, 0],
                [5, 'Ama Koomson', 'ama@example.com', '+233 24 888 9999', 'Central', 'Cape Coast Metropolitan', 'customer', 'password123', '', '', null, null, 1, 0],
                [6, 'Yaw Owusu', 'yaw@example.com', '+233 26 444 3322', 'Greater Accra', 'Tema Metropolitan', 'artisan', 'password123', 'https://picsum.photos/seed/yaw/150/150', 'Experienced carpenter specialized in custom cabinets, modern roofing, and furniture restoration. Clean jobs and durable designs.', 3, 6, 0, 12]
            ];
            $stmt = $pdo->prepare("INSERT INTO users (id, full_name, email, phone, region, district, role, password, profile_photo, bio, trade_category_id, years_of_experience, is_approved, profile_views) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            foreach ($users as $u) {
                $stmt->execute($u);
            }
        }

        // Seed initial enquiries if empty
        $countEnquiries = $pdo->query("SELECT COUNT(*) FROM enquiries")->fetchColumn();
        if ($countEnquiries == 0) {
            $enquiries = [
                [1, 5, 1, 'Hello Emmanuel, I have a leaking pipe under my kitchen sink that needs urgent fixing in East Legon. Are you available this afternoon?', 'Hello Ama, yes I am available. I can be there by 3:00 PM. Please send me your specific GPS address.', 'Replied'],
                [2, 5, 3, 'Hi Kofi, my living room socket sparked this morning and now there is no power in that section. Can you help?', null, 'Pending']
            ];
            $stmt = $pdo->prepare("INSERT INTO enquiries (id, customer_id, artisan_id, message, reply, status) VALUES (?, ?, ?, ?, ?, ?)");
            foreach ($enquiries as $enq) {
                $stmt->execute($enq);
            }
        }

        // Seed initial reviews if empty
        $countReviews = $pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn();
        if ($countReviews == 0) {
            $reviews = [
                [1, 5, 1, 5, 'Emmanuel was very professional and punctual. He found the leak in less than 15 minutes and fixed it. His rates were also very reasonable. Highly recommend!'],
                [2, 5, 3, 4, 'Great communication and expert wiring service. Recommending him to everyone in Eastern region!']
            ];
            $stmt = $pdo->prepare("INSERT INTO reviews (id, customer_id, artisan_id, rating, text) VALUES (?, ?, ?, ?, ?)");
            foreach ($reviews as $rev) {
                $stmt->execute($rev);
            }
        }

        // Seed initial saved_artisans if empty
        $countSaved = $pdo->query("SELECT COUNT(*) FROM saved_artisans")->fetchColumn();
        if ($countSaved == 0) {
            $pdo->exec("INSERT INTO saved_artisans (id, customer_id, artisan_id) VALUES (1, 5, 1)");
        }

        // Seed initial gallery_photos if empty
        $countGallery = $pdo->query("SELECT COUNT(*) FROM gallery_photos")->fetchColumn();
        if ($countGallery == 0) {
            $photos = [
                [1, 1, 'https://picsum.photos/seed/work1/400/300'],
                [2, 1, 'https://picsum.photos/seed/work2/400/300'],
                [3, 2, 'https://picsum.photos/seed/work3/400/300']
            ];
            $stmt = $pdo->prepare("INSERT INTO gallery_photos (id, artisan_id, photo_url) VALUES (?, ?, ?)");
            foreach ($photos as $ph) {
                $stmt->execute($ph);
            }
        }
    } else {
        // Standard MySQL config for production environments
        $pdo = new PDO("mysql:host=localhost;dbname=skillsconnect;charset=utf8", "root", "");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }
} catch (PDOException $e) {
    // Graceful error reporting
    die("Database Connection failed: " . $e->getMessage());
}
?>
