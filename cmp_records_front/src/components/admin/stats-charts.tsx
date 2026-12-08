"use client"

import {
    ArcElement,
    BarElement,
    CategoryScale,
    Chart as ChartJS,
    Legend,
    LinearScale,
    Tooltip,
    type ChartOptions,
} from "chart.js"
import { Bar, Doughnut } from "react-chartjs-2"
import { formatCents } from "@/lib/money"

ChartJS.register(CategoryScale, LinearScale, BarElement, ArcElement, Tooltip, Legend)

const AXIS_COLOR = "rgb(156, 163, 175)" // gray-400
const GRID_COLOR = "rgba(75, 85, 99, 0.4)" // gray-600
// Largeur maximale d'une barre : sans elle, la période « Mois en cours » (un seul mois) occupe toute la largeur
const MAX_BAR_THICKNESS = 64

export interface MonthlyBookingsPoint {
    label: string // ex. "janv. 2026"
    confirmed: number
    cancelled: number
}

/** Réservations confirmées et annulées par mois. */
export function MonthlyBookingsChart({ points, ariaLabel }: { points: MonthlyBookingsPoint[]; ariaLabel: string }) {
    const data = {
        labels: points.map((p) => p.label),
        datasets: [
            {
                label: "Confirmées",
                data: points.map((p) => p.confirmed),
                backgroundColor: "rgba(250, 204, 21, 0.8)",
                maxBarThickness: MAX_BAR_THICKNESS,
            },
            {
                label: "Annulées",
                data: points.map((p) => p.cancelled),
                backgroundColor: "rgba(239, 68, 68, 0.6)",
                maxBarThickness: MAX_BAR_THICKNESS,
            },
        ],
    }

    const options: ChartOptions<"bar"> = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: "top", labels: { color: AXIS_COLOR } } },
        scales: {
            x: { ticks: { color: AXIS_COLOR }, grid: { color: GRID_COLOR } },
            y: { beginAtZero: true, ticks: { color: AXIS_COLOR, precision: 0 }, grid: { color: GRID_COLOR } },
        },
    }

    return (
        <div className="relative h-72">
            <Bar data={data} options={options} role="img" aria-label={ariaLabel} />
        </div>
    )
}

export interface MonthlyRevenuePoint {
    label: string // ex. "janv. 2026"
    revenueCents: number
}

const euroTickFormatter = new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 0 })

/**
 * Chiffre d'affaires par mois. Chart.js a besoin de nombres : les barres sont tracées en euros (centimes / 100,
 * affichage seulement), les infobulles reprennent le montant exact formaté à partir des centimes.
 */
export function MonthlyRevenueChart({ points, ariaLabel }: { points: MonthlyRevenuePoint[]; ariaLabel: string }) {
    const data = {
        labels: points.map((p) => p.label),
        datasets: [
            {
                label: "Chiffre d'affaires",
                data: points.map((p) => p.revenueCents / 100),
                backgroundColor: "rgba(52, 211, 153, 0.75)",
                maxBarThickness: MAX_BAR_THICKNESS,
            },
        ],
    }

    const options: ChartOptions<"bar"> = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: { callbacks: { label: (ctx) => formatCents(points[ctx.dataIndex]?.revenueCents ?? 0) } },
        },
        scales: {
            x: { ticks: { color: AXIS_COLOR }, grid: { color: GRID_COLOR } },
            y: {
                beginAtZero: true,
                ticks: { color: AXIS_COLOR, callback: (value) => `${euroTickFormatter.format(Number(value))} €` },
                grid: { color: GRID_COLOR },
            },
        },
    }

    return (
        <div className="relative h-72">
            <Bar data={data} options={options} role="img" aria-label={ariaLabel} />
        </div>
    )
}

export interface ServiceHoursSlice {
    label: string
    hours: number
}

// Liste de services dynamique : palette parcourue en boucle
const SERVICE_COLORS = [
    "rgba(250, 204, 21, 0.85)",
    "rgba(96, 165, 250, 0.85)",
    "rgba(52, 211, 153, 0.85)",
    "rgba(244, 114, 182, 0.85)",
    "rgba(167, 139, 250, 0.85)",
    "rgba(251, 146, 60, 0.85)",
]

/** Répartition des heures réservées (confirmées) par service. */
export function ServiceHoursChart({ slices, ariaLabel }: { slices: ServiceHoursSlice[]; ariaLabel: string }) {
    const data = {
        labels: slices.map((s) => s.label),
        datasets: [
            {
                label: "Heures réservées",
                data: slices.map((s) => s.hours),
                backgroundColor: slices.map((_, i) => SERVICE_COLORS[i % SERVICE_COLORS.length]),
                borderColor: "rgb(17, 24, 39)", // gray-900
            },
        ],
    }

    const options: ChartOptions<"doughnut"> = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: "bottom", labels: { color: AXIS_COLOR } } },
    }

    return (
        <div className="relative h-72">
            <Doughnut data={data} options={options} role="img" aria-label={ariaLabel} />
        </div>
    )
}
