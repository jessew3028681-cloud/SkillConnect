"use client";

import React, { useState, useRef, useEffect } from "react";
import {
  Sparkles,
  Zap,
  BrainCircuit,
  Search,
  MapPin,
  Image as ImageIcon,
  Send,
  Loader2,
  Trash2,
  Download,
  AlertCircle,
  HelpCircle
} from "lucide-react";

interface Message {
  id: string;
  role: "user" | "model";
  text: string;
  mode?: string;
  imageUrl?: string;
  sources?: Array<{ title: string; uri: string }>;
}

export default function AIAssistantPage() {
  const [messages, setMessages] = useState<Message[]>([
    {
      id: "initial-welcome",
      role: "model",
      text: "Hello! I am your SkillsConnect Ghana AI Project Assistant.\n\nI can help you diagnose home repairs, estimate project costs in Ghana Cedis, look up current hardware store items using Google Search, find physical supply shops with Google Maps, or generate visual concept ideas for your furniture or fashion designs. \n\nSelect an AI mode below and let me know how I can help you today!",
    },
  ]);

  // Input states
  const [prompt, setPrompt] = useState("");
  const [mode, setMode] = useState<"low-latency" | "thinking" | "search-grounding" | "maps-grounding" | "image">("low-latency");
  const [imageSize, setImageSize] = useState<"1K" | "2K" | "4K">("1K");
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState("");

  const chatEndRef = useRef<HTMLDivElement>(null);

  // Auto-scroll to bottom of chat thread
  useEffect(() => {
    chatEndRef.current?.scrollIntoView({ behavior: "smooth" });
  }, [messages, loading]);

  const handleSendMessage = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!prompt.trim()) return;

    setError("");
    setLoading(true);

    const userMessageText = prompt;
    setPrompt("");

    const userMessageId = `user-${Date.now()}`;
    const userMsg: Message = {
      id: userMessageId,
      role: "user",
      text: userMessageText,
      mode,
    };

    setMessages((prev) => [...prev, userMsg]);

    try {
      // Setup payload for multi-turn chat history
      // Filter out initial welcome and make sure history format is clean
      const chatHistory = messages
        .filter((msg) => msg.id !== "initial-welcome")
        .map((msg) => ({
          role: msg.role,
          content: msg.text,
        }));

      const res = await fetch("/api/gemini", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          mode,
          prompt: userMessageText,
          chatHistory: mode === "image" ? undefined : chatHistory, // Image generation is single turn
          size: mode === "image" ? imageSize : undefined,
        }),
      });

      const data = await res.json();

      if (!res.ok) {
        throw new Error(data.error || "Failed to communicate with AI.");
      }

      const assistantMessageId = `ai-${Date.now()}`;
      
      if (mode === "image") {
        setMessages((prev) => [
          ...prev,
          {
            id: assistantMessageId,
            role: "model",
            text: data.description || `Generated concept visual image in high-quality **${imageSize}** resolution:`,
            imageUrl: data.imageUrl,
            mode,
          },
        ]);
      } else {
        setMessages((prev) => [
          ...prev,
          {
            id: assistantMessageId,
            role: "model",
            text: data.text,
            sources: data.sources || [],
            mode,
          },
        ]);
      }

    } catch (err: any) {
      console.error(err);
      setError(err.message || "Something went wrong. Please check your connection and retry.");
    } finally {
      setLoading(false);
    }
  };

  const handleClearHistory = () => {
    if (confirm("Are you sure you want to clear your conversation history?")) {
      setMessages([
        {
          id: "initial-welcome",
          role: "model",
          text: "Conversation cleared. Select an AI Mode below and prompt me with any project or design query!",
        },
      ]);
      setError("");
    }
  };

  const suggestPrompt = (text: string, selectedMode: typeof mode) => {
    setPrompt(text);
    setMode(selectedMode);
  };

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        
        {/* LEFT COLUMN: CONTROL & CONFIG BOARD */}
        <div className="lg:col-span-4 space-y-6">
          <div className="bg-white border border-gray-150 rounded-2xl p-6 shadow-sm space-y-6 sticky top-24">
            
            <div className="border-b pb-4">
              <h1 className="text-xl font-extrabold text-gray-900 tracking-tight flex items-center gap-2" style={{ fontFamily: "Space Grotesk, sans-serif" }}>
                <Sparkles className="h-5 w-5 text-purple-600" />
                <span>AI Project Assistant</span>
              </h1>
              <p className="text-xs text-gray-400 leading-relaxed mt-1.5">
                Vetted calculations, material diagnostics, pricing lookups, and visual design blueprints.
              </p>
            </div>

            {/* Config Mode Selection list */}
            <div className="space-y-3">
              <label className="text-xs font-bold text-gray-400 uppercase tracking-wider block">Select AI Modality</label>
              
              <div className="flex flex-col gap-2">
                {/* 1. Low Latency */}
                <button
                  onClick={() => setMode("low-latency")}
                  className={`flex items-start gap-3 p-3 rounded-xl border text-left transition-all ${
                    mode === "low-latency"
                      ? "bg-green-50/50 border-green-500 text-green-900 shadow-sm"
                      : "bg-white border-gray-150 text-gray-700 hover:bg-gray-50/50"
                  }`}
                >
                  <Zap className={`h-4.5 w-4.5 mt-0.5 shrink-0 ${mode === "low-latency" ? "text-green-600" : "text-gray-400"}`} />
                  <div>
                    <h4 className="text-xs font-bold leading-tight">Low Latency (Fast)</h4>
                    <p className="text-[10px] text-gray-400 leading-tight mt-0.5">Quick diagnostic help with gemini-3.1-flash-lite.</p>
                  </div>
                </button>

                {/* 2. Pro Thinking */}
                <button
                  onClick={() => setMode("thinking")}
                  className={`flex items-start gap-3 p-3 rounded-xl border text-left transition-all ${
                    mode === "thinking"
                      ? "bg-purple-50/50 border-purple-500 text-purple-900 shadow-sm"
                      : "bg-white border-gray-150 text-gray-700 hover:bg-gray-50/50"
                  }`}
                >
                  <BrainCircuit className={`h-4.5 w-4.5 mt-0.5 shrink-0 ${mode === "thinking" ? "text-purple-600" : "text-gray-400"}`} />
                  <div>
                    <h4 className="text-xs font-bold leading-tight">Pro Thinking (High Reasoning)</h4>
                    <p className="text-[10px] text-gray-400 leading-tight mt-0.5">Detailed estimations in Cedis using gemini-3.1-pro-preview.</p>
                  </div>
                </button>

                {/* 3. Search Grounding */}
                <button
                  onClick={() => setMode("search-grounding")}
                  className={`flex items-start gap-3 p-3 rounded-xl border text-left transition-all ${
                    mode === "search-grounding"
                      ? "bg-blue-50/50 border-blue-500 text-blue-900 shadow-sm"
                      : "bg-white border-gray-150 text-gray-700 hover:bg-gray-50/50"
                  }`}
                >
                  <Search className={`h-4.5 w-4.5 mt-0.5 shrink-0 ${mode === "search-grounding" ? "text-blue-600" : "text-gray-400"}`} />
                  <div>
                    <h4 className="text-xs font-bold leading-tight">Web Search Grounding</h4>
                    <p className="text-[10px] text-gray-400 leading-tight mt-0.5">Retrieve active material retail market prices from Google.</p>
                  </div>
                </button>

                {/* 4. Maps Grounding */}
                <button
                  onClick={() => setMode("maps-grounding")}
                  className={`flex items-start gap-3 p-3 rounded-xl border text-left transition-all ${
                    mode === "maps-grounding"
                      ? "bg-amber-50/50 border-amber-500 text-amber-900 shadow-sm"
                      : "bg-white border-gray-150 text-gray-700 hover:bg-gray-50/50"
                  }`}
                >
                  <MapPin className={`h-4.5 w-4.5 mt-0.5 shrink-0 ${mode === "maps-grounding" ? "text-amber-600" : "text-gray-400"}`} />
                  <div>
                    <h4 className="text-xs font-bold leading-tight">Google Maps Grounding</h4>
                    <p className="text-[10px] text-gray-400 leading-tight mt-0.5">Locate hardware depots, suppliers & shops in Ghana.</p>
                  </div>
                </button>

                {/* 5. Image Generation */}
                <button
                  onClick={() => setMode("image")}
                  className={`flex items-start gap-3 p-3 rounded-xl border text-left transition-all ${
                    mode === "image"
                      ? "bg-rose-50/50 border-rose-500 text-rose-900 shadow-sm"
                      : "bg-white border-gray-150 text-gray-700 hover:bg-gray-50/50"
                  }`}
                >
                  <ImageIcon className={`h-4.5 w-4.5 mt-0.5 shrink-0 ${mode === "image" ? "text-rose-600" : "text-gray-400"}`} />
                  <div>
                    <h4 className="text-xs font-bold leading-tight">Image Blueprint Generator</h4>
                    <p className="text-[10px] text-gray-400 leading-tight mt-0.5">Generate high-quality styling, carpentry, or dress ideas.</p>
                  </div>
                </button>
              </div>
            </div>

            {/* Conditional Affordance for Image Size explicitly required by task! */}
            {mode === "image" && (
              <div className="space-y-2 pt-4 border-t border-gray-50">
                <label className="text-xs font-bold text-gray-400 uppercase tracking-wider block">Choose Image Size (Resolution)</label>
                <div className="grid grid-cols-3 gap-2">
                  {(["1K", "2K", "4K"] as const).map((sz) => (
                    <button
                      key={sz}
                      type="button"
                      onClick={() => setImageSize(sz)}
                      className={`py-2 text-xs font-bold border rounded-lg transition-all ${
                        imageSize === sz
                          ? "bg-rose-600 border-rose-600 text-white shadow"
                          : "bg-white border-gray-200 text-gray-700 hover:bg-gray-50"
                      }`}
                    >
                      {sz}
                    </button>
                  ))}
                </div>
                <p className="text-[10px] text-gray-400 font-medium">
                  Using high-quality model **gemini-3-pro-image-preview**.
                </p>
              </div>
            )}

            <button
              onClick={handleClearHistory}
              className="w-full text-center text-xs font-semibold text-gray-400 hover:text-red-500 py-1 border-t border-gray-50 pt-4 block"
            >
              Clear Conversation History
            </button>

          </div>
        </div>

        {/* RIGHT COLUMN: MULTI-TURN CONVERSATION WINDOW */}
        <div className="lg:col-span-8 flex flex-col h-[75vh] bg-white border border-gray-150 rounded-2xl shadow-sm overflow-hidden">
          
          {/* Chat Window Header */}
          <div className="p-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
            <div className="flex items-center gap-2">
              <span className="h-2 w-2 rounded-full bg-green-500 animate-pulse"></span>
              <span className="text-xs font-bold text-gray-400 uppercase tracking-wider">Active Workspace</span>
            </div>
            
            {/* Quick Helper Tips */}
            <div className="text-xs text-gray-400 font-medium flex items-center gap-1">
              <HelpCircle className="h-3.5 w-3.5" />
              <span>Scroll to view citations</span>
            </div>
          </div>

          {/* Messages Thread list */}
          <div className="flex-grow overflow-y-auto p-5 space-y-5">
            {messages.map((msg) => (
              <div
                key={msg.id}
                className={`flex ${msg.role === "user" ? "justify-end" : "justify-start"}`}
              >
                <div
                  className={`max-w-[85%] rounded-2xl p-4 shadow-sm text-sm ${
                    msg.role === "user"
                      ? "bg-green-600 text-white rounded-tr-none"
                      : "bg-gray-50 text-gray-800 border rounded-tl-none space-y-4"
                  }`}
                >
                  <p className="whitespace-pre-line leading-relaxed">{msg.text}</p>

                  {/* Render Image if applicable */}
                  {msg.imageUrl && (
                    <div className="space-y-2 mt-2">
                      <div className="relative rounded-xl overflow-hidden border bg-black/5 aspect-square max-w-sm">
                        <img
                          src={msg.imageUrl}
                          alt="AI generated design idea"
                          className="w-full h-full object-cover"
                        />
                      </div>
                      <div className="flex items-center gap-2">
                        <a
                          href={msg.imageUrl}
                          download={`blueprint-design-${imageSize}.png`}
                          className="inline-flex items-center gap-1 bg-white border text-gray-700 text-xs font-bold px-3 py-1.5 rounded-lg hover:bg-gray-50 shadow-sm"
                        >
                          <Download className="h-3.5 w-3.5" />
                          <span>Download Image ({imageSize})</span>
                        </a>
                      </div>
                    </div>
                  )}

                  {/* Render Citations Sources from Grounding */}
                  {msg.sources && msg.sources.length > 0 && (
                    <div className="pt-3 border-t border-gray-200 space-y-1.5">
                      <p className="text-[10px] font-bold text-blue-700 uppercase tracking-wider flex items-center gap-1">
                        <Search className="h-3 w-3" />
                        <span>Sources Referenced:</span>
                      </p>
                      <ul className="space-y-1 text-xs">
                        {msg.sources.map((src, idx) => (
                          <li key={idx}>
                            <a
                              href={src.uri}
                              target="_blank"
                              rel="noreferrer"
                              className="text-blue-600 hover:underline font-medium flex items-center gap-1"
                            >
                              <span>[{idx + 1}]</span>
                              <span className="truncate max-w-sm">{src.title}</span>
                            </a>
                          </li>
                        ))}
                      </ul>
                    </div>
                  )}
                </div>
              </div>
            ))}

            {loading && (
              <div className="flex justify-start">
                <div className="bg-gray-50 border rounded-2xl rounded-tl-none p-4 flex items-center gap-2 text-sm text-gray-500 font-medium">
                  <Loader2 className="h-4 w-4 animate-spin text-purple-600 shrink-0" />
                  <span>
                    {mode === "image"
                      ? `Synthesizing ${imageSize} design blueprint visual...`
                      : mode === "thinking"
                      ? "Pro Thinking Engine running (calculating detailed metrics)..."
                      : "Formulating response..."}
                  </span>
                </div>
              </div>
            )}

            {error && (
              <div className="p-3 bg-red-50 border border-red-100 rounded-xl text-red-600 text-xs font-semibold flex items-center gap-2 leading-relaxed">
                <AlertCircle className="h-4.5 w-4.5 shrink-0" />
                <span>{error}</span>
              </div>
            )}

            <div ref={chatEndRef} />
          </div>

          {/* Prompt suggestions panel (visible before typing) */}
          {prompt === "" && messages.length <= 1 && (
            <div className="p-4 border-t border-gray-50 bg-gray-50/20">
              <p className="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-2">Try Suggested Prompts</p>
              <div className="flex flex-wrap gap-2">
                <button
                  onClick={() => suggestPrompt("How much does it cost to rewire a 3-bedroom house in Accra? Give me a full cost breakdown.", "thinking")}
                  className="text-xs bg-white border px-3 py-1.5 rounded-full hover:bg-gray-50 transition-all font-medium text-purple-700"
                >
                  ⚡ Cost Estimate (Thinking Mode)
                </button>
                <button
                  onClick={() => suggestPrompt("Find verified hardware retail stores in Tema near the motorway.", "maps-grounding")}
                  className="text-xs bg-white border px-3 py-1.5 rounded-full hover:bg-gray-50 transition-all font-medium text-amber-700"
                >
                  🗺️ Local hardware suppliers (Maps)
                </button>
                <button
                  onClick={() => suggestPrompt("A high-end modern minimalist wooden TV cabinet shelf unit design.", "image")}
                  className="text-xs bg-white border px-3 py-1.5 rounded-full hover:bg-gray-50 transition-all font-medium text-rose-700"
                >
                  🎨 Generate TV Cabinet Design (Image)
                </button>
              </div>
            </div>
          )}

          {/* Interactive Chat Prompt Form Input */}
          <form onSubmit={handleSendMessage} className="p-4 border-t border-gray-100 bg-white flex gap-3">
            <input
              type="text"
              placeholder={
                mode === "image"
                  ? `Describe design to generate in ${imageSize} resolution...`
                  : mode === "thinking"
                  ? "Ask for complex cost estimations or project planning..."
                  : "Type your query here..."
              }
              value={prompt}
              onChange={(e) => setPrompt(e.target.value)}
              className="flex-grow text-sm px-4 py-3 border border-gray-200 rounded-xl outline-none focus:border-green-500 focus:ring-0 text-gray-700"
              disabled={loading}
              required
            />
            <button
              type="submit"
              disabled={loading || !prompt.trim()}
              className="bg-green-600 hover:bg-green-700 disabled:opacity-40 text-white p-3 rounded-xl shadow transition-all shrink-0"
            >
              {loading ? <Loader2 className="h-5 w-5 animate-spin" /> : <Send className="h-5 w-5" />}
            </button>
          </form>

        </div>

      </div>
    </div>
  );
}
