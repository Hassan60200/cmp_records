"use client"

import { Label } from "@/components/ui/label"
import { Textarea } from "@/components/ui/textarea"

interface MessageInputProps {
  message: string
  onMessageChange: (message: string) => void
}

export function MessageInput({ message, onMessageChange }: MessageInputProps) {
  return (
    <div className="space-y-2">
      <Label className="text-gray-300">Message (optionnel)</Label>
      <Textarea
        value={message}
        onChange={(e) => onMessageChange(e.target.value)}
        placeholder="Décrivez votre projet, vos besoins spécifiques..."
        className="bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400 min-h-[100px]"
      />
    </div>
  )
}
