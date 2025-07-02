'use client';

import React from 'react';
import FullCalendar from '@fullcalendar/react';
import timeGridWeek from '@fullcalendar/timegrid';
import frLocale from '@fullcalendar/core/locales/fr';
import Image from 'next/image';

export default function Booking() {
    const handleSelect = (info) => {
        console.log(info)
        alert(`Créneau sélectionné :\nDu ${info.startStr} au ${info.endStr}`);
    };

    return (
        <div className="min-h-screen bg-gray-100 dark:bg-gray-900 px-4 py-12">
            {/* Texte centré */}
            <div className="max-w-3xl mx-auto text-center mb-12">
                <h2 className="text-3xl font-bold text-gray-900 dark:text-white mb-4">
                    Réserve ta session studio
                </h2>
                <p className="text-gray-700 dark:text-gray-300 leading-relaxed mb-4">
                    Sélectionne ton créneau dans le calendrier ci-dessous. Le studio est ouvert de 8h à 20h tous les jours.
                </p>
                <ul className="text-sm text-gray-600 dark:text-gray-400 list-disc list-inside space-y-1 text-left max-w-md mx-auto">
                    <li>Créneaux de 30 minutes</li>
                    <li>Confirmation instantanée</li>
                    <li>Paiement possible en ligne ou sur place</li>
                </ul>
            </div>

            {/* Calendrier pleine largeur */}
            <div className="w-full px-2 md:px-6">
                <div className="bg-white dark:bg-gray-800 p-4 rounded-xl shadow-lg overflow-hidden">
                    <FullCalendar
                        plugins={[timeGridWeek]}
                        initialView="timeGridWeek"
                        locale={frLocale}
                        selectable={true}
                        selectMirror={true}
                        select={handleSelect}
                        slotMinTime="08:00:00"
                        slotMaxTime="20:00:00"
                        slotDuration="00:30:00"
                        headerToolbar={{
                            left: 'prev,next today',
                            center: 'title',
                            right: 'timeGridWeek,timeGridDay',
                        }}
                        height="auto"
                    />
                </div>
            </div>
        </div>
    );
}
