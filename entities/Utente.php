<?php

namespace entities;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'utente')]
class Utente
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'smallint')]
    private $id;

    #[ORM\Column(type: 'string')]
    private $nome;

    #[ORM\Column(type: 'string')]
    private $cognome;

    #[ORM\Column(type: 'string', unique: true)]
    private $username;

    #[ORM\Column(type: 'string')]
    private $password;

    #[ORM\Column(type: 'smallint', options: ['default' => '0'])]
    private $livello;

    /** Name of the file in upload/profili/ */
    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $foto = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private $dataPrimoAccesso;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private $dataUltimoAccesso;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private $dataUltimoAggiornamento;

    /**
     * Get the value of id
     */
    public function getId()
    {
        return $this->id;
    }

    /**
     * Get the value of nome
     */
    public function getNome()
    {
        return $this->nome;
    }

    /**
     * Set the value of nome
     *
     * @return  self
     */
    public function setNome($nome)
    {
        $this->nome = $nome;

        return $this;
    }

    /**
     * Get the value of cognome
     */
    public function getCognome()
    {
        return $this->cognome;
    }

    /**
     * Set the value of cognome
     *
     * @return  self
     */
    public function setCognome($cognome)
    {
        $this->cognome = $cognome;

        return $this;
    }

    /**
     * Get the value of username
     */
    public function getUsername()
    {
        return $this->username;
    }

    /**
     * Set the value of username
     *
     * @return  self
     */
    public function setUsername($username)
    {
        $this->username = $username;

        return $this;
    }

    /**
     * Get the stored password hash
     */
    public function getPassword()
    {
        return $this->password;
    }

    /**
     * Hash and set the password
     *
     * @param string $plainPassword password in clear text
     * @return  self
     */
    public function setPassword(string $plainPassword)
    {
        $this->password = password_hash($plainPassword, PASSWORD_DEFAULT);

        return $this;
    }

    /**
     * Check a clear text password against the stored value.
     *
     * Passwords saved before hashing was introduced are stored in clear text:
     * they are still accepted, so they can be rehashed at the next login.
     */
    public function verifyPassword(string $plainPassword): bool
    {
        if ($this->password === null || $this->password === '') {
            return false;
        }

        if ($this->isPasswordHashed()) {
            return password_verify($plainPassword, $this->password);
        }

        return hash_equals($this->password, $plainPassword);
    }

    /**
     * True when the stored password must be (re)hashed: legacy clear text
     * value or hash made with outdated algorithm/options.
     */
    public function passwordNeedsRehash(): bool
    {
        return !$this->isPasswordHashed()
            || password_needs_rehash($this->password, PASSWORD_DEFAULT);
    }

    private function isPasswordHashed(): bool
    {
        return password_get_info((string) $this->password)['algo'] !== null;
    }

    /**
     * Get the value of livello
     */
    public function getLivello()
    {
        return $this->livello;
    }

    /**
     * Set the value of livello
     *
     * @return  self
     */
    public function setLivello($livello)
    {
        $this->livello = $livello;

        return $this;
    }

    public function getFoto(): ?string
    {
        return $this->foto;
    }

    public function setFoto(?string $foto): self
    {
        $this->foto = $foto;

        return $this;
    }

    /**
     * Get the value of dataPrimoAccesso
     */
    public function getDataPrimoAccesso()
    {
        return $this->dataPrimoAccesso;
    }

    /**
     * Set the value of dataPrimoAccesso
     *
     * @return  self
     */
    public function setDataPrimoAccesso($dataPrimoAccesso)
    {
        $this->dataPrimoAccesso = $dataPrimoAccesso;

        return $this;
    }

    /**
     * Get the value of dataUltimoAccesso
     */
    public function getDataUltimoAccesso()
    {
        return $this->dataUltimoAccesso;
    }

    /**
     * Set the value of dataUltimoAccesso
     *
     * @return  self
     */
    public function setDataUltimoAccesso($dataUltimoAccesso)
    {
        $this->dataUltimoAccesso = $dataUltimoAccesso;

        return $this;
    }

    /**
     * Get the value of dataUltimoAggiornamento
     */
    public function getDataUltimoAggiornamento()
    {
        return $this->dataUltimoAggiornamento;
    }

    /**
     * Set the value of dataUltimoAggiornamento
     *
     * @return  self
     */
    public function setDataUltimoAggiornamento($dataUltimoAggiornamento)
    {
        $this->dataUltimoAggiornamento = $dataUltimoAggiornamento;

        return $this;
    }
}
