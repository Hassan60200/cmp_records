'use client';

import React from 'react';
import FullCalendar from '@fullcalendar/react';
import timeGridWeek from '@fullcalendar/timegrid';
import frLocale from '@fullcalendar/core/locales/fr';

export default function Booking() {
    const handleSelect = (info) => {
        alert(`Créneau sélectionné :\nDu ${info.startStr} au ${info.endStr}`);
        // Ici tu peux ouvrir un modal, envoyer une requête, etc.
    };
    return (
        <div className={"mt-6 bg-dark-800 p-4 rounded-lg shadow-md"}>
            <FullCalendar
                plugins={[timeGridWeek]}
                initialView="timeGridWeek"
                locale={frLocale}
                selectable={true}
                selectMirror={true}
                select={handleSelect}
                headerToolbar={{
                    left: 'prev,next',
                    center: 'title',
                    right: 'timeGridWeek,timeGridDay',
                }}
            />
        </div>
    );
}
