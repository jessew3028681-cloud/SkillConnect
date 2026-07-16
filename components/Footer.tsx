import React from "react";
import Link from "next/link";
import { Wrench, Mail, Phone, MapPin, Facebook, Twitter, Instagram, Linkedin } from "lucide-react";

export default function Footer() {
  return (
    <footer className="bg-gray-900 text-gray-300 mt-16 border-t border-gray-800">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div className="grid grid-cols-1 md:grid-cols-4 gap-8">
          {/* Brand Col */}
          <div className="space-y-4">
            <Link href="/" className="flex items-center gap-2 text-xl font-bold text-white">
              <Wrench className="h-6 w-6 text-green-500" />
              <span>SkillsConnect</span>
            </Link>
            <p className="text-sm text-gray-400 leading-relaxed">
              Ghana&apos;s trusted national directory platform connecting local, vetted, and verified artisans with clients requiring plumbing, electrical, carpentry, masonry, sewing, styling, and general home repair services.
            </p>
          </div>

          {/* Quick Links */}
          <div>
            <h3 className="text-sm font-semibold text-white tracking-wider uppercase mb-4">Quick Links</h3>
            <ul className="space-y-2.5 text-sm">
              <li>
                <Link href="/" className="hover:text-green-400 transition-colors">
                  Home
                </Link>
              </li>
              <li>
                <Link href="/browse" className="hover:text-green-400 transition-colors">
                  Browse Services
                </Link>
              </li>
              <li>
                <Link href="/ai-assistant" className="hover:text-green-400 transition-colors">
                  AI Project Assistant
                </Link>
              </li>
              <li>
                <Link href="/register" className="hover:text-green-400 transition-colors">
                  Become an Artisan
                </Link>
              </li>
            </ul>
          </div>

          {/* Services Category Shortcuts */}
          <div>
            <h3 className="text-sm font-semibold text-white tracking-wider uppercase mb-4">Top Services</h3>
            <ul className="space-y-2.5 text-sm text-gray-400">
              <li>Emergency Plumbing & Leak Repair</li>
              <li>Home & Office Wiring & Repairs</li>
              <li>Custom Carpentry & Furniture Repairs</li>
              <li>Building Construction & Masonry</li>
              <li>Hairdressing & Beauty Styling</li>
            </ul>
          </div>

          {/* Contact Details */}
          <div>
            <h3 className="text-sm font-semibold text-white tracking-wider uppercase mb-4">Get In Touch</h3>
            <ul className="space-y-3 text-sm text-gray-400">
              <li className="flex items-center gap-2">
                <Mail className="h-4 w-4 text-green-500" />
                <a href="mailto:info@skillsconnectgh.com" className="hover:text-white transition-colors">
                  info@skillsconnectgh.com
                </a>
              </li>
              <li className="flex items-center gap-2">
                <Phone className="h-4 w-4 text-green-500" />
                <a href="tel:+233241234567" className="hover:text-white transition-colors">
                  +233 24 123 4567
                </a>
              </li>
              <li className="flex items-center gap-2">
                <MapPin className="h-4 w-4 text-green-500" />
                <span>Accra, Ghana</span>
              </li>
            </ul>

            {/* Socials */}
            <div className="flex gap-4 mt-5">
              <a href="#" className="p-2 rounded bg-gray-800 text-gray-400 hover:bg-green-600 hover:text-white transition-all">
                <Facebook className="h-4 w-4" />
              </a>
              <a href="#" className="p-2 rounded bg-gray-800 text-gray-400 hover:bg-green-600 hover:text-white transition-all">
                <Twitter className="h-4 w-4" />
              </a>
              <a href="#" className="p-2 rounded bg-gray-800 text-gray-400 hover:bg-green-600 hover:text-white transition-all">
                <Instagram className="h-4 w-4" />
              </a>
              <a href="#" className="p-2 rounded bg-gray-800 text-gray-400 hover:bg-green-600 hover:text-white transition-all">
                <Linkedin className="h-4 w-4" />
              </a>
            </div>
          </div>
        </div>

        <div className="mt-12 pt-8 border-t border-gray-800 text-center text-xs text-gray-500">
          <p>&copy; {new Date().getFullYear()} SkillsConnect Ghana. All rights reserved. Connecting trusted skills near you.</p>
        </div>
      </div>
    </footer>
  );
}
