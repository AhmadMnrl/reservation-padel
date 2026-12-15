export default function FieldError({ message }: { message?: string }) { return message ? <p className="mt-1 text-xs font-medium text-coral">{message}</p> : null; }
