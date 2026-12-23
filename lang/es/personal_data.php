<?php

declare(strict_types=1);

// What a person reads in the copy of their data (#75) and the administration in the panel
return [
    'yes' => 'Sí',
    'no' => 'No',
    'none' => 'Ninguno',
    'month' => ':month de :year',

    'kinds' => [
        'game_session' => 'Partida',
        'campaign' => 'Campaña',
        'tournament' => 'Torneo',
        'event' => 'Evento',
        'forum_post' => 'Mensaje del foro',
        'forum_discussion' => 'Debate del foro',
        'membership_year' => 'Año como socio',
        'survey_response' => 'Respuesta a una encuesta',
        'venue_booking' => 'Reserva del local',
        'account' => 'Cuenta en la web',
        'profile_completed' => 'Perfil completado',
        'proposal' => 'Propuesta',
        'other' => 'Otra actividad',
    ],

    'roles' => [
        'player' => 'Jugador',
        'director' => 'Dirección',
        'organizer' => 'Organización',
        'creator' => 'Creación',
        'attendee' => 'Asistencia',
        'author' => 'Autoría',
        'respondent' => 'Respuesta',
        'booker' => 'Reserva',
        'member' => 'Socio',
        'proposer' => 'Propuesta',
        'owner' => 'Titular',
        'other' => 'Otro papel',
    ],

    'sources' => [
        'rule' => 'Por regla',
        'manual' => 'A mano',
        'bulk' => 'En lote',
        'challenge' => 'Por reto',
        'member_challenge' => 'Por reto de socios',
        'other' => 'Otro origen',
    ],

    'activity' => [
        'label' => 'Actividad que cuenta para los logros',
        'categories' => [
            'facts' => 'Actividades en las que has participado, con tu papel, la fecha y el puesto',
            'facts_purpose' => 'Calcular tus logros, tus puntos y los retos. Las demás personas solo ven totales.',
            'mentor' => 'Quién dirigió la primera partida de cada persona',
            'mentor_purpose' => 'Conceder el logro Mentor. La copia dice a cuántas personas has dado la bienvenida, pero no quiénes son ni quién dirigió tu primera partida, porque son datos de otras personas.',
        ],
        'records' => [
            'mentor' => 'Logro Mentor',
            'first_game' => 'Tu primera partida',
        ],
        'fields' => [
            'when' => 'Fecha',
            'role' => 'Papel',
            'details' => 'Detalles',
            'placement' => 'Puesto',
            'welcomed' => 'Personas a las que has dado la bienvenida',
            'first_game_reviewed' => 'Revisada para el logro Mentor de quien la dirigió',
        ],
    ],

    'challenges' => [
        'label' => 'Retos',
        'categories' => [
            'taking_part' => 'Lo que has aportado a cada reto, si contabas como socio y si sales en su lista',
            'taking_part_purpose' => 'Contar el total de cada reto y dar la recompensa a quien ha contribuido.',
            'managing' => 'Los retos que has creado o cerrado',
            'managing_purpose' => 'Saber quién del equipo ha creado o cerrado cada reto.',
        ],
        'records' => [
            'challenge' => 'Reto ":name"',
        ],
        'fields' => [
            'contribution' => 'Tu aportación',
            'last_contribution' => 'Última aportación',
            'member' => 'Contabas como socio',
            'listed' => 'En la lista de quienes lo consiguieron desde',
            'created' => 'Lo creaste',
            'closed' => 'Lo cerraste',
        ],
    ],

    'grants' => [
        'label' => 'Logros',
        'categories' => [
            'held' => 'Los logros que tienes y los avisos que esperan',
            'held_purpose' => 'Enseñar tus logros, tus puntos y tu nivel. Del logro Mentor la copia solo dice el mes, para no señalar a la persona nueva.',
            'history' => 'El historial de tus logros, con el motivo que escribió el equipo',
            'history_purpose' => 'Saber qué se ha concedido o retirado, cuándo y por qué.',
            'team' => 'Los logros que has concedido o retirado a otras personas',
            'team_purpose' => 'Saber quién del equipo hizo cada cosa. La copia no dice a quién ni el motivo, porque son datos de esas personas.',
        ],
        'records' => [
            'held' => 'Logro ":name"',
            'history_granted' => 'Historial: se te concedió ":name"',
            'history_revoked' => 'Historial: se te retiró ":name"',
            'team_granted' => 'Concediste ":name" a una persona',
            'team_revoked' => 'Retiraste ":name" a una persona',
        ],
        'fields' => [
            'granted' => 'Conseguido',
            'when' => 'Fecha',
            'source' => 'Origen',
            'season' => 'Temporada',
            'reason' => 'Motivo',
            'notice' => 'Aviso',
        ],
        'notice' => [
            'waiting' => 'Pendiente de avisar o de anunciar',
            'silent' => 'Sin aviso',
            'told' => 'Con aviso',
        ],
    ],

    'preferences' => [
        'label' => 'Preferencias de logros',
        'categories' => [
            'choices' => 'Si ocultas tus logros, cuáles destacas y si sales en la clasificación',
            'choices_purpose' => 'Enseñar tus logros como has elegido.',
            'announcing' => 'Si anuncias tus logros raros',
            'announcing_purpose' => 'Incluirte en el resumen mensual, solo si lo activas.',
        ],
        'fields' => [
            'hidden' => 'Ocultas tus logros',
            'featured' => 'Destacados',
            'announce_rare' => 'Anuncias tus logros raros',
            'in_leaderboard' => 'Sales en la clasificación',
            'saved_at' => 'Último cambio',
        ],
    ],

    'recognitions' => [
        'label' => 'Reconocimientos',
        'categories' => [
            'recognitions' => 'Los reconocimientos que has dado y recibido, con su partida o campaña',
            'recognitions_purpose' => 'Reconocer lo bueno de quienes juegan juntos. La copia no dice quién te los dio ni a quién se los diste, y de los recibidos solo dice el mes, porque son datos de otras personas.',
            'prompts' => 'Las partidas y campañas por las que se te ha invitado a reconocer a alguien',
            'prompts_purpose' => 'No invitarte dos veces por la misma.',
        ],
        'records' => [
            'received' => 'Has recibido ":type"',
            'given' => 'Has dado ":type"',
            'invitation' => 'Invitación a reconocer a alguien',
        ],
        'fields' => [
            'month' => 'Mes',
            'when' => 'Fecha',
            'kind' => 'Por',
        ],
    ],
];
