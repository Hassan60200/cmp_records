import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { User } from "lucide-react"
import type { User as UserType } from "@/hooks/useAuth"

interface UserInfoProps {
  user: UserType
}

export function UserInfo({ user }: UserInfoProps) {
  return (
    <div className="space-y-4">
      <h3 className="text-lg font-semibold text-white flex items-center">
        <User className="mr-2 h-5 w-5" />
        Vos informations
      </h3>
      <div className="grid md:grid-cols-2 gap-4">
        <div className="space-y-2">
          <Label className="text-gray-300">Nom</Label>
          <Input
            value={`${user.lastName || ""}`}
            disabled
            className="bg-gray-800/50 border-gray-600 text-white disabled:opacity-50"
          />
        </div>
          <div className="space-y-2">
              <Label className="text-gray-300">Prénom</Label>
              <Input
                  value={`${user.firstName || ""}`}
                  disabled
                  className="bg-gray-800/50 border-gray-600 text-white disabled:opacity-50"
              />
          </div>
        <div className="space-y-2">
          <Label className="text-gray-300">Email</Label>
          <Input
            value={user.email}
            disabled
            className="bg-gray-800/50 border-gray-600 text-white disabled:opacity-50"
          />
        </div>
      </div>
    </div>
  )
}
