<?php

namespace App\Modules\Monitoring\Domain;

/**
 * Strictly allow-listed browser telemetry event types (FR-12).
 */
enum ActivityEventType: string
{
    case FullscreenEntered = 'fullscreen_entered';
    case FullscreenExited = 'fullscreen_exited';
    case FullscreenRestored = 'fullscreen_restored';
    case FullscreenDenied = 'fullscreen_denied';
    case FullscreenUnsupported = 'fullscreen_unsupported';
    case VisibilityHidden = 'visibility_hidden';
    case VisibilityVisible = 'visibility_visible';
    case WindowBlur = 'window_blur';
    case WindowFocus = 'window_focus';
    case ProhibitedShortcut = 'prohibited_shortcut';
    case CopyBlocked = 'copy_blocked';
    case PasteBlocked = 'paste_blocked';
    case ContextMenuBlocked = 'context_menu_blocked';
    case NetworkOffline = 'network_offline';
    case NetworkReconnected = 'network_reconnected';

    public function label(): string
    {
        return match ($this) {
            self::FullscreenEntered => 'Fullscreen Entered',
            self::FullscreenExited => 'Fullscreen Exited',
            self::FullscreenRestored => 'Fullscreen Restored',
            self::FullscreenDenied => 'Fullscreen Permission Denied',
            self::FullscreenUnsupported => 'Fullscreen Unsupported',
            self::VisibilityHidden => 'Tab Hidden / Minimized',
            self::VisibilityVisible => 'Tab Visible',
            self::WindowBlur => 'Window Focus Lost',
            self::WindowFocus => 'Window Focused',
            self::ProhibitedShortcut => 'Restricted Shortcut Blocked',
            self::CopyBlocked => 'Copy Attempt Blocked',
            self::PasteBlocked => 'Paste Attempt Blocked',
            self::ContextMenuBlocked => 'Context Menu Blocked',
            self::NetworkOffline => 'Connection Lost',
            self::NetworkReconnected => 'Connection Restored',
        };
    }

    public function countsAsInterruption(): bool
    {
        return $this === self::FullscreenExited || $this === self::FullscreenDenied;
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::FullscreenExited, self::FullscreenDenied, self::ProhibitedShortcut => 'warning',
            self::FullscreenEntered, self::FullscreenRestored, self::NetworkReconnected, self::VisibilityVisible, self::WindowFocus => 'success',
            self::NetworkOffline, self::VisibilityHidden, self::WindowBlur, self::FullscreenUnsupported => 'info',
            self::CopyBlocked, self::PasteBlocked, self::ContextMenuBlocked => 'neutral',
        };
    }
}
