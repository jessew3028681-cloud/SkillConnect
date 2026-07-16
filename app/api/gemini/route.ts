import { NextRequest, NextResponse } from "next/server";
import { GoogleGenAI, Modality } from "@google/genai";

// Initialize the GoogleGenAI SDK with the server key and correct telemetry user agent
const ai = new GoogleGenAI({
  apiKey: process.env.GEMINI_API_KEY,
  httpOptions: {
    headers: {
      "User-Agent": "aistudio-build",
    },
  },
});

export async function POST(req: NextRequest) {
  try {
    const body = await req.json();
    const { mode, prompt, chatHistory, tools, size } = body;

    if (!prompt) {
      return NextResponse.json({ error: "Prompt is required" }, { status: 400 });
    }

    // IMAGE GENERATION MODE
    if (mode === "image") {
      const selectedSize = size || "1K"; // 1K, 2K, 4K
      
      try {
        const response = await ai.models.generateContent({
          model: "gemini-3-pro-image-preview",
          contents: {
            parts: [{ text: prompt }],
          },
          config: {
            imageConfig: {
              aspectRatio: "1:1",
              imageSize: selectedSize,
            },
          },
        });

        let base64Image = "";
        let descriptionText = "";

        if (response.candidates?.[0]?.content?.parts) {
          for (const part of response.candidates[0].content.parts) {
            if (part.inlineData?.data) {
              base64Image = `data:image/png;base64,${part.inlineData.data}`;
            } else if (part.text) {
              descriptionText = part.text;
            }
          }
        }

        if (!base64Image) {
          return NextResponse.json(
            { error: "Image generation failed. No image data returned." },
            { status: 500 }
          );
        }

        return NextResponse.json({ imageUrl: base64Image, description: descriptionText });
      } catch (imageError: any) {
        console.error("Gemini Image Gen Error:", imageError);
        const isQuota = imageError.message?.includes("Quota exceeded") || 
                        imageError.message?.includes("RESOURCE_EXHAUSTED") || 
                        imageError.status === "RESOURCE_EXHAUSTED" || 
                        imageError.code === 429;
        
        if (isQuota) {
          return NextResponse.json(
            { 
              error: "Image generation requires a paid API key and is currently unavailable on the Gemini free tier. Please enable a paid plan or select a paid model in your AI Studio settings to generate high-quality concepts." 
            }, 
            { status: 429 }
          );
        }
        return NextResponse.json(
          { error: imageError.message || "An error occurred during image generation." },
          { status: 500 }
        );
      }
    }

    // CHAT / TEXT MODES:
    // Determine model and configuration based on requested mode
    let selectedModel = "gemini-3.5-flash"; // Default general model
    const config: any = {};

    if (mode === "low-latency") {
      selectedModel = "gemini-3.1-flash-lite";
    } else if (mode === "thinking") {
      selectedModel = "gemini-3.1-pro-preview";
      config.thinkingConfig = {
        thinkingLevel: "HIGH", // Strict rule: ThinkingLevel.HIGH / "HIGH"
      };
      // Do not set maxOutputTokens for high thinking as per strict rule
    } else if (mode === "search-grounding") {
      selectedModel = "gemini-3.5-flash";
      config.tools = [{ googleSearch: {} }];
    } else if (mode === "maps-grounding") {
      selectedModel = "gemini-3.5-flash";
      config.tools = [{ googleMaps: {} }];
    }

    // Set a solid system instruction giving a specific professional role for SkillsConnect Ghana
    config.systemInstruction = `You are the SkillsConnect Ghana AI Assistant.
SkillsConnect Ghana is a premier directory connecting vetted local artisans (plumbers, electricians, carpenters, masons, hairdressers, fashion designers) in Ghana.
Your job is to assist clients and artisans with technical help, cost estimation, design ideas, finding local resources, and troubleshooting home repair issues in Ghana.
Be polite, professional, culturally relevant to Ghana, and informative. Reference local context (cedis, locations) where appropriate.`;

    // Multi-turn Chat support or Single turn content generation wrapper with fallback
    const executeGeminiCall = async (model: string, contents: any, callConfig: any) => {
      try {
        return await ai.models.generateContent({
          model: model,
          contents: contents,
          config: callConfig,
        });
      } catch (err: any) {
        console.error(`Gemini call failed with model ${model}:`, err);
        
        // If we tried any model other than the baseline gemini-3.5-flash, fall back to gemini-3.5-flash
        if (model !== "gemini-3.5-flash") {
          console.log(`Error occurred with model ${model}. Falling back to gemini-3.5-flash...`);
          const fallbackConfig = { ...callConfig };
          if (fallbackConfig.thinkingConfig) {
            delete fallbackConfig.thinkingConfig;
          }
          try {
            return await ai.models.generateContent({
              model: "gemini-3.5-flash",
              contents: contents,
              config: fallbackConfig,
            });
          } catch (fallbackErr: any) {
            console.error("Fallback to gemini-3.5-flash failed:", fallbackErr);
            // If fallback failed and had tools, retry without tools
            if (fallbackConfig.tools) {
              console.log("Fallback with tools failed. Retrying without tools...");
              const noToolsConfig = { ...fallbackConfig };
              delete noToolsConfig.tools;
              try {
                return await ai.models.generateContent({
                  model: "gemini-3.5-flash",
                  contents: contents,
                  config: noToolsConfig,
                });
              } catch (finalErr: any) {
                throw finalErr;
              }
            }
            throw fallbackErr;
          }
        }
        
        // If we already called gemini-3.5-flash but it failed because of tools (e.g. search or maps grounding not configured/authorized)
        if (callConfig.tools) {
          console.log("Grounding tool call failed. Retrying gemini-3.5-flash without tools...");
          const noToolsConfig = { ...callConfig };
          delete noToolsConfig.tools;
          try {
            return await ai.models.generateContent({
              model: "gemini-3.5-flash",
              contents: contents,
              config: noToolsConfig,
            });
          } catch (finalErr: any) {
            throw finalErr;
          }
        }
        
        throw err;
      }
    };

    // Prepare contents
    let contents: any;
    if (chatHistory && Array.isArray(chatHistory) && chatHistory.length > 0) {
      const formattedHistory = chatHistory.map((msg: any) => ({
        role: msg.role === "user" ? "user" : "model",
        parts: [{ text: msg.content || msg.text || "" }],
      }));

      // Append current prompt
      formattedHistory.push({
        role: "user",
        parts: [{ text: prompt }],
      });
      contents = formattedHistory;
    } else {
      contents = prompt;
    }

    const response = await executeGeminiCall(selectedModel, contents, config);

    // Extract text and grounding sources if any
    const text = response.text || "";
    const sources: any[] = [];
    
    const chunks = response.candidates?.[0]?.groundingMetadata?.groundingChunks;
    if (chunks) {
      for (const chunk of chunks) {
        if (chunk.web) {
          sources.push({
            title: chunk.web.title,
            uri: chunk.web.uri,
          });
        }
      }
    }

    return NextResponse.json({ text, sources });

  } catch (error: any) {
    console.error("Gemini API Route Error:", error);
    return NextResponse.json(
      { error: error.message || "An error occurred with Gemini processing." },
      { status: 500 }
    );
  }
}
