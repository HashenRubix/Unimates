export default function Logo({ className = "text-3xl" }) {
  return (
    <span className={`font-serif font-bold ${className}`}>
      <span className="text-[#0a1f44]">Uni</span>
      <span className="text-[#2979ff]">Mates</span>
    </span>
  );
}