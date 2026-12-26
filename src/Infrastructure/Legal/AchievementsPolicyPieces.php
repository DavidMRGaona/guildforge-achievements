<?php

declare(strict_types=1);

namespace Modules\Achievements\Infrastructure\Legal;

use App\Application\Legal\Contracts\AbstractPrivacyPolicyPieces;
use App\Application\Legal\DTOs\PolicyLineDTO;
use App\Application\Legal\DTOs\PolicyListItemDTO;
use App\Application\Legal\DTOs\PolicyUseDTO;
use App\Domain\Legal\Enums\PolicyListSlot;
use App\Domain\PersonalData\PersonalDataLegalBasis;

/**
 * What the privacy policy says about the achievements (achievements#95). In Spanish and written here, as the policy is
 * only put together in Spanish. It has no dependencies: the core also asks for it while the module is off.
 *
 * It says no more of others than what the module shows them (README, «Privacidad»). Whoever changes what is
 * kept, who sees it or what an erasure leaves goes over these texts too.
 */
final class AchievementsPolicyPieces extends AbstractPrivacyPolicyPieces
{
    public function uses(): array
    {
        return [
            new PolicyUseDTO(
                key: 'achievements.achievements',
                title: 'Logros',
                data: 'Las actividades en las que participa, con su papel, la fecha y, si los hay, el puesto y detalles como el sistema de juego, los logros y los puntos que consigue, lo que aporta a los retos (si sale en la lista de quienes los consiguieron y, en los que son solo para socios, si contaba como socio) y los reconocimientos que da o recibe de otras personas, con las invitaciones a darlos, para calcular sus logros y mostrarlos. Si juega partidas, también quién dirigió la primera, si consta, para el logro Mentor. Esa persona puede saber así que usted no había jugado antes. La web no se lo dice a nadie más. Guardamos el historial de lo que se concede o se retira, con el motivo que escribe el equipo y quién lo hizo, y lo que usted elige sobre sus logros, como ocultarlos o destacar algunos. Quien puede ver su perfil ve sus logros con el mes en que los consiguió y sus totales, nunca la actividad concreta. Quien recibe un reconocimiento ve quién se lo dio. El equipo que los gestiona ve además qué día consiguió cada logro y, para moderarlos, los reconocimientos que da y recibe. Puede ocultar sus logros y salir de la clasificación.',
                legalBasis: 'Interés legítimo de la asociación en reconocer la participación (art. 6.1.f RGPD). Para anunciar los logros poco frecuentes hace falta su consentimiento (art. 6.1.a), que viene desactivado.',
                legalBases: [PersonalDataLegalBasis::LegitimateInterests, PersonalDataLegalBasis::Consent],
                mandatory: 'No.',
                retention: 'Mientras exista la cuenta. Al anonimizarla se borran sus actividades, quién dirigió su primera partida, sus logros, su parte en los retos, los reconocimientos que dio y recibió, las invitaciones a darlos y lo que eligió. Del historial queda qué logro se concedió o se retiró, cuándo y quién del equipo lo hizo, pero no que fue a usted ni el motivo. Lo que usted hizo como parte del equipo se queda, sin su nombre.',
            ),
        ];
    }

    public function retention(): array
    {
        return [
            new PolicyLineDTO('<strong>Registro de logros:</strong> Mientras exista la cuenta.'),
        ];
    }

    public function listItems(): array
    {
        return [
            new PolicyListItemDTO(PolicyListSlot::Participation, 'logros'),
            // Who created or closed each one
            new PolicyListItemDTO(PolicyListSlot::ManagedThings, 'los retos de los logros'),
        ];
    }
}
