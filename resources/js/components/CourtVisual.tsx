import { Move3d } from 'lucide-react';

export default function CourtVisual({ compact = false, number = '01' }: { compact?: boolean; number?: string }) {
    return (
        <div className={`court-visual ${compact ? 'court-visual--compact' : ''}`} aria-label="Visual lapangan padel">
            <div className="court-glow" />
            <div className="court-model">
                <div className="court-glass court-glass--back" />
                <div className="court-glass court-glass--left" />
                <div className="court-glass court-glass--right" />
                <div className="court-floor">
                    <span className="court-line court-line--outer" />
                    <span className="court-line court-line--middle" />
                    <span className="court-line court-line--service" />
                    <span className="court-net" />
                </div>
                <span className="court-number">{number}</span>
            </div>
            {!compact && <div className="court-orbit"><Move3d size={14} /> gerakkan untuk menjelajah</div>}
        </div>
    );
}
