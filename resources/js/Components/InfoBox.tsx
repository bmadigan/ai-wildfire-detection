interface InfoBoxProps {
    children: React.ReactNode;
}

export default function InfoBox({ children }: InfoBoxProps) {
    return (
        <div className="bg-blue-50 border border-blue-100 rounded-lg px-4 py-3 text-sm text-gray-700">
            {children}
        </div>
    );
}
