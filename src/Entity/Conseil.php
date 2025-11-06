<?php


namespace App\Entity;


use App\Repository\ConseilRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Ulid;
use Symfony\Bridge\Doctrine\IdGenerator\UlidGenerator;


#[ORM\Entity(repositoryClass: ConseilRepository::class)]
#[ORM\Table(name: 'conseils')]
class Conseil
{
  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column]
  private ?int $id = null;


  #[ORM\Column(type: 'text')]
  private string $content;

  #[ORM\Column(type: 'json')]
  private array $months = [];

  #[ORM\Column(options: ['default' => 'CURRENT_TIMESTAMP'])]
  private \DateTimeImmutable $createdAt;


  #[ORM\Column]
  private \DateTimeImmutable $updatedAt;


  public function __construct()
  {
    $now = new \DateTimeImmutable();
    $this->createdAt = $now;
    $this->updatedAt = $now;
  }


  public function getId(): ?int
  {
    return $this->id;
  }


  public function getContent(): string
  {
    return $this->content;
  }
  public function setContent(string $content): self
  {
    $this->content = $content;
    return $this;
  }


  /** @return list<int> */
  public function getMonths(): array
  {
    return $this->months;
  }
  /** @param list<int> $months */
  public function setMonths(array $months): self
  {
    $this->months = array_values(array_unique($months));
    return $this;
  }

  public function getCreatedAt(): \DateTimeImmutable
  {
    return $this->createdAt;
  }
  public function setCreatedAt(\DateTimeImmutable $dt): self
  {
    $this->createdAt = $dt;
    return $this;
  }

  public function getUpdatedAt(): \DateTimeImmutable
  {
    return $this->updatedAt;
  }
  public function setUpdatedAt(\DateTimeImmutable $dt): self
  {
    $this->updatedAt = $dt;
    return $this;
  }
}
