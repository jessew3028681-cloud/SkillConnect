"use client";

import React, { useState } from "react";
import Link from "next/link";
import { usePathname } from "next/navigation";
import { useAuth } from "./AuthContext";
import { Wrench, User as UserIcon, LogOut, LayoutDashboard, Sparkles, Menu, X } from "lucide-react";

export default function Navbar() {
  const { user, logout } = useAuth();
  const pathname = usePathname();
  const [isOpen, setIsOpen] = useState(false);
  const [showDropdown, setShowDropdown] = useState(false);

  const isActive = (path: string) => pathname === path;

  return (
    <nav className="bg-white border-b border-gray-100 sticky top-0 z-50 shadow-sm" id="navbar">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="flex justify-between h-16">
          {/* Logo */}
          <div className="flex items-center">
            <Link href="/" className="flex items-center gap-2 text-xl font-bold text-gray-900 tracking-tight">
              <Wrench className="h-6 w-6 text-green-600" />
              <span className="text-green-600">Skills</span>
              <span className="text-gray-900">Connect</span>
            </Link>
          </div>

          {/* Desktop Nav Links */}
          <div className="hidden md:flex items-center space-x-8">
            <Link
              href="/"
              className={`text-sm font-medium transition-colors ${
                isActive("/") ? "text-green-600 font-semibold" : "text-gray-600 hover:text-green-600"
              }`}
            >
              Home
            </Link>
            <Link
              href="/browse"
              className={`text-sm font-medium transition-colors ${
                isActive("/browse") ? "text-green-600 font-semibold" : "text-gray-600 hover:text-green-600"
              }`}
            >
              Browse Services
            </Link>
            <Link
              href="/ai-assistant"
              className={`flex items-center gap-1.5 text-sm font-medium text-purple-700 bg-purple-50 px-3 py-1.5 rounded-full transition-colors hover:bg-purple-100 ${
                isActive("/ai-assistant") ? "ring-2 ring-purple-600" : ""
              }`}
            >
              <Sparkles className="h-4 w-4" />
              AI Project Assistant
            </Link>
          </div>

          {/* User Section (Desktop) */}
          <div className="hidden md:flex items-center gap-4">
            {user ? (
              <div className="relative">
                <button
                  onClick={() => setShowDropdown(!showDropdown)}
                  className="flex items-center gap-2 text-sm font-medium text-gray-700 bg-gray-50 border border-gray-200 px-3.5 py-2 rounded-lg hover:bg-gray-100 transition-colors focus:outline-none"
                >
                  <div className="h-6 w-6 rounded-full bg-green-100 flex items-center justify-center text-green-700 font-semibold uppercase text-xs">
                    {user.full_name[0]}
                  </div>
                  <span>{user.full_name}</span>
                  <span className="text-xs text-gray-400 capitalize bg-white border px-1.5 py-0.5 rounded ml-1">
                    {user.role}
                  </span>
                </button>

                {showDropdown && (
                  <div className="absolute right-0 mt-2 w-56 rounded-lg shadow-lg bg-white border border-gray-100 py-1 z-50">
                    <div className="px-4 py-2 border-b border-gray-50">
                      <p className="text-xs text-gray-400 font-semibold tracking-wider uppercase">Signed in as</p>
                      <p className="text-sm font-medium text-gray-900 truncate">{user.email}</p>
                    </div>

                    <Link
                      href="/dashboard"
                      onClick={() => setShowDropdown(false)}
                      className="flex items-center gap-2 px-4 py-2.5 text-sm text-gray-700 hover:bg-green-50 hover:text-green-700 transition-colors"
                    >
                      <LayoutDashboard className="h-4 w-4" />
                      Go to Dashboard
                    </Link>

                    <button
                      onClick={() => {
                        logout();
                        setShowDropdown(false);
                      }}
                      className="flex items-center gap-2 w-full text-left px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 transition-colors border-t border-gray-50"
                    >
                      <LogOut className="h-4 w-4" />
                      Sign Out
                    </button>
                  </div>
                )}
              </div>
            ) : (
              <div className="flex items-center gap-3">
                <Link
                  href="/login"
                  className="text-sm font-medium text-gray-700 hover:text-green-600 px-3.5 py-2 rounded-lg transition-colors"
                >
                  Login
                </Link>
                <Link
                  href="/register"
                  className="text-sm font-medium text-white bg-green-600 hover:bg-green-700 px-4 py-2 rounded-lg shadow-sm transition-colors"
                >
                  Register
                </Link>
              </div>
            )}
          </div>

          {/* Hamburger (Mobile) */}
          <div className="flex items-center md:hidden">
            <button
              onClick={() => setIsOpen(!isOpen)}
              className="p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none"
            >
              {isOpen ? <X className="h-6 w-6" /> : <Menu className="h-6 w-6" />}
            </button>
          </div>
        </div>
      </div>

      {/* Mobile Menu */}
      {isOpen && (
        <div className="md:hidden border-t border-gray-100 bg-white px-4 pt-2 pb-4 space-y-2">
          <Link
            href="/"
            onClick={() => setIsOpen(false)}
            className={`block px-3 py-2 rounded-md text-base font-medium ${
              isActive("/") ? "bg-green-50 text-green-700 font-semibold" : "text-gray-700 hover:bg-gray-50 hover:text-green-600"
            }`}
          >
            Home
          </Link>
          <Link
            href="/browse"
            onClick={() => setIsOpen(false)}
            className={`block px-3 py-2 rounded-md text-base font-medium ${
              isActive("/browse") ? "bg-green-50 text-green-700 font-semibold" : "text-gray-700 hover:bg-gray-50 hover:text-green-600"
            }`}
          >
            Browse Services
          </Link>
          <Link
            href="/ai-assistant"
            onClick={() => setIsOpen(false)}
            className={`flex items-center gap-1.5 px-3 py-2 rounded-md text-base font-medium text-purple-700 bg-purple-50 ${
              isActive("/ai-assistant") ? "ring-2 ring-purple-600" : ""
            }`}
          >
            <Sparkles className="h-5 w-5 text-purple-600" />
            AI Project Assistant
          </Link>

          <hr className="my-2 border-gray-100" />

          {user ? (
            <div className="space-y-1 pt-1">
              <div className="px-3 py-2">
                <p className="text-xs text-gray-400 uppercase font-semibold">Logged in as</p>
                <p className="text-sm font-semibold text-gray-900">{user.full_name}</p>
                <p className="text-xs text-gray-500 truncate">{user.email}</p>
              </div>
              <Link
                href="/dashboard"
                onClick={() => setIsOpen(false)}
                className="flex items-center gap-2 px-3 py-2.5 rounded-md text-base font-medium text-gray-700 hover:bg-gray-50 hover:text-green-600"
              >
                <LayoutDashboard className="h-5 w-5 text-gray-400" />
                Go to Dashboard
              </Link>
              <button
                onClick={() => {
                  logout();
                  setIsOpen(false);
                }}
                className="flex items-center gap-2 w-full text-left px-3 py-2.5 rounded-md text-base font-medium text-red-600 hover:bg-red-50"
              >
                <LogOut className="h-5 w-5 text-red-400" />
                Sign Out
              </button>
            </div>
          ) : (
            <div className="grid grid-cols-2 gap-2 pt-2">
              <Link
                href="/login"
                onClick={() => setIsOpen(false)}
                className="text-center text-sm font-medium text-gray-700 bg-gray-50 hover:bg-gray-100 px-3 py-2 rounded-lg transition-colors border"
              >
                Login
              </Link>
              <Link
                href="/register"
                onClick={() => setIsOpen(false)}
                className="text-center text-sm font-medium text-white bg-green-600 hover:bg-green-700 px-3 py-2 rounded-lg shadow-sm transition-colors"
              >
                Register
              </Link>
            </div>
          )}
        </div>
      )}
    </nav>
  );
}
