"use client"

import { apiUrl } from "@/lib/api"
import {useEffect, useState} from "react"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Badge } from "@/components/ui/badge"
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table"
import { Search, Edit, Trash2, Mail, Phone } from "lucide-react"


const API_URL = apiUrl("/admin/users");
interface User {
    id: number
    firstName: string
    lastName: string
    email: string
    cellPhone: string
    roles: string[]
}
export default function UsersPage() {
    const [searchTerm, setSearchTerm] = useState("")
    const [users, setUsers] = useState<User[]>([])

    const getAllUsers = async () => {
        try {
            const response = await fetch(API_URL);
            if (!response.ok) {
                throw new Error("Erreur lors de la récupération des utilisateurs");
            }
            const data = await response.json();
            setUsers(data);
        } catch (error) {
            console.error("Erreur:", error);
        }
    }
    const getRoleInfo = (roles: string[]) => {
        if (roles.includes("ROLE_ADMIN")) {
            return {
                label: "Administrateur",
                className: "bg-purple-900/50 text-purple-300 border-purple-700",
            };
        }
        return {
            label: "Artiste",
            className: "bg-blue-900/50 text-blue-300 border-blue-700",
        };
    };

    useEffect(() => {
        getAllUsers();
    }, []);

    const filteredUsers = users.filter(
        (user) =>
            user.firstName.toLowerCase().includes(searchTerm.toLowerCase()) ||
            user.lastName.toLowerCase().includes(searchTerm.toLowerCase()) ||
            user.email.toLowerCase().includes(searchTerm.toLowerCase()),
    )

    return (
        <div className="space-y-6">
            {/* Header */}
            <div className="flex items-center justify-center mt-5">
                <div>
                    <h1 className="text-3xl font-bold text-white">Gestion des utilisateurs</h1>
                    <p className="text-gray-400 mt-2">Gérez les comptes utilisateurs de votre plateforme</p>
                </div>
            </div>

            {/* Stats Cards */}
            <div className="grid grid-cols-1 md:grid-cols-4 gap-6">
                <Card className="bg-gray-900/50 border-gray-700">
                    <CardHeader className="pb-2">
                        <CardTitle className="text-sm font-medium text-gray-400">Total utilisateurs</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold text-white">{users.length}</div>
                    </CardContent>
                </Card>

                <Card className="bg-gray-900/50 border-gray-700">
                    <CardHeader className="pb-2">
                        <CardTitle className="text-sm font-medium text-gray-400">Utilisateurs actifs</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold text-white">142</div>
                        <p className="text-xs text-green-400">+8% ce mois</p>
                    </CardContent>
                </Card>

                <Card className="bg-gray-900/50 border-gray-700">
                    <CardHeader className="pb-2">
                        <CardTitle className="text-sm font-medium text-gray-400">Nouveaux ce mois</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold text-white">23</div>
                        <p className="text-xs text-yellow-400">+15% vs mois dernier</p>
                    </CardContent>
                </Card>

                <Card className="bg-gray-900/50 border-gray-700">
                    <CardHeader className="pb-2">
                        <CardTitle className="text-sm font-medium text-gray-400">Artistes</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold text-white">89</div>
                        <p className="text-xs text-gray-400">57% du total</p>
                    </CardContent>
                </Card>
            </div>

            {/* Search and Filters */}
            <Card className="bg-gray-900/50 border-gray-700">
                <CardHeader>
                    <CardTitle className="text-white">Liste des utilisateurs</CardTitle>
                    <CardDescription className="text-gray-400">
                        Recherchez et gérez tous les utilisateurs inscrits
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <div className="flex items-center space-x-4 mb-6">
                        <div className="relative flex-1">
                            <Search className="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 h-4 w-4" />
                            <Input
                                placeholder="Rechercher par nom ou email..."
                                value={searchTerm}
                                onChange={(e) => setSearchTerm(e.target.value)}
                                className="pl-10 bg-gray-800/50 border-gray-600 text-white placeholder-gray-400 focus:border-yellow-400 focus:ring-yellow-400"
                            />
                        </div>
                    </div>

                    {/* Users Table */}
                    <div className="rounded-lg border border-gray-700 overflow-hidden">
                        <Table>
                            <TableHeader>
                                <TableRow className="border-gray-700 hover:bg-gray-800/50">
                                    <TableHead className="text-gray-300">Utilisateur</TableHead>
                                    <TableHead className="text-gray-300">Contact</TableHead>
                                    <TableHead className="text-gray-300">Rôle</TableHead>
                                    <TableHead className="text-gray-300">Actions</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {filteredUsers.map((user) => (
                                    <TableRow key={user.id} className="border-gray-700 hover:bg-gray-800/50">
                                        <TableCell>
                                            <div>
                                                <div className="font-medium text-white">
                                                    {user.firstName} {user.lastName}
                                                </div>
                                                <div className="text-sm text-gray-400">ID: {user.id}</div>
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            <div className="space-y-1">
                                                <div className="flex items-center text-gray-300">
                                                    <Mail className="mr-2 h-3 w-3" />
                                                    <span className="text-sm">{user.email}</span>
                                                </div>
                                                <div className="flex items-center text-gray-300">
                                                    <Phone className="mr-2 h-3 w-3" />
                                                    <span className="text-sm">{user.cellPhone}</span>
                                                </div>
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            {(() => {
                                                const { label, className } = getRoleInfo(user.roles ?? []);
                                                return <Badge className={className}>{label}</Badge>;
                                            })()}
                                        </TableCell>
                                        <TableCell>
                                            <div className="flex items-center space-x-2">
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    className="border-gray-600 text-gray-300 hover:bg-gray-800 hover:text-yellow-400 bg-transparent"
                                                >
                                                    <Edit className="h-3 w-3" />
                                                </Button>
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    className="border-red-600 text-red-400 hover:bg-red-900/50 hover:text-red-300 bg-transparent"
                                                >
                                                    <Trash2 className="h-3 w-3" />
                                                </Button>
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </div>
                </CardContent>
            </Card>
        </div>
    )
}
